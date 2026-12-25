<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\User;
use App\Models\Bill;
use App\Notifications\BillDueNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** R10: bills and reminders. */
class BillTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Account $bank;
    private Category $food;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-15 12:00:00');
        $this->user = User::factory()->create();
        $this->bank = $this->user->accounts()->create(['name' => 'Bank', 'type' => 'bank', 'opening_balance' => 10000]);
        $this->food = Category::create(['name' => 'Food', 'type' => 'expense']);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Wi-Fi', 'amount' => '800', 'category_id' => $this->food->id, 'due_date' => '2026-12-31', 'repeat' => 'monthly',
        ], $overrides);
    }

    private function bill(array $overrides = []): Bill
    {
        $this->actingAs($this->user)->post('/bills', $this->payload($overrides))->assertRedirect('/bills')->assertSessionHasNoErrors();

        return Bill::latest('id')->first();
    }

    public function test_user_can_add_view_edit_and_delete_a_bill(): void
    {
        $this->actingAs($this->user)->get('/bills/create')->assertOk();
        $bill = $this->bill();

        $this->get('/bills')->assertOk()->assertSee('Wi-Fi')->assertSee('Due in 16 days');
        $this->get("/bills/{$bill->id}/edit")->assertOk();
        $this->put("/bills/{$bill->id}", $this->payload(['amount' => 900]))->assertSessionHasNoErrors();
        $this->assertEquals(900, $bill->fresh()->amount);

        $this->delete("/bills/{$bill->id}")->assertRedirect('/bills');
        $this->assertDatabaseCount('bills', 0);
    }

    public function test_paying_records_the_expense_and_adds_the_next_bill(): void
    {
        $bill = $this->bill();
        $this->post("/bills/{$bill->id}/pay", ['account_id' => $this->bank->id])->assertSessionHasNoErrors();

        $this->assertTrue($bill->fresh()->is_paid);
        $this->assertSame(9200.0, $this->bank->fresh()->currentBalance());
        $this->assertSame('Bill: Wi-Fi', $bill->fresh()->transaction->note);
        $this->assertSame('2027-01-31', Bill::where('is_paid', false)->sole()->due_date->toDateString());

        // Paying again changes nothing.
        $this->post("/bills/{$bill->id}/pay", ['account_id' => $this->bank->id])->assertSessionHasErrors('bill');
        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseCount('bills', 2);
        $this->get('/bills')->assertOk()->assertSee('Paid from Bank');
    }

    public function test_a_bill_for_the_31st_returns_to_the_31st_after_a_short_month(): void
    {
        $this->bill(['due_date' => '2027-01-31']);

        foreach (['2027-02-28', '2027-03-31', '2027-04-30'] as $expected) {
            $bill = Bill::where('is_paid', false)->sole();
            $this->post("/bills/{$bill->id}/pay");
            $this->assertSame($expected, Bill::where('is_paid', false)->sole()->due_date->toDateString());
        }
        $this->assertDatabaseCount('transactions', 0); // no account chosen, so no expense
    }

    public function test_a_single_bill_does_not_repeat_and_paying_can_raise_a_budget_warning(): void
    {
        $this->user->budgets()->create(['category_id' => $this->food->id, 'month' => '2026-12', 'limit_amount' => 1000]);
        $bill = $this->bill(['repeat' => 'none']);

        $this->post("/bills/{$bill->id}/pay", ['account_id' => $this->bank->id])->assertSessionHas('warning', 'Food: 80% of the ৳1,000.00 budget is used.');
        $this->assertDatabaseCount('bills', 1);
    }

    public function test_reminder_email_is_sent_once_from_three_days_before(): void
    {
        Notification::fake();
        $bill = $this->bill(['due_date' => '2026-12-19']);

        $this->artisan('bills:send-reminders')->assertSuccessful();
        Notification::assertNothingSent();

        $this->travelTo('2026-12-16 08:00:00');
        $this->artisan('bills:send-reminders')->assertSuccessful();
        $this->artisan('bills:send-reminders')->assertSuccessful();
        Notification::assertSentToTimes($this->user, BillDueNotification::class, 1);

        $mail = (new BillDueNotification($bill->fresh()))->toMail($this->user);
        $this->assertStringContainsString('Wi-Fi', $mail->subject);
        $this->assertStringContainsString('19 Dec 2026', $mail->render()->toHtml());

        // A new due date gets its own reminder.
        $this->put("/bills/{$bill->id}", $this->payload(['due_date' => '2026-12-18']));
        $this->artisan('bills:send-reminders');
        Notification::assertSentToTimes($this->user, BillDueNotification::class, 2);
    }

    public function test_in_app_reminder_shows_until_the_bill_is_paid(): void
    {
        $bill = $this->bill(['due_date' => '2026-12-14', 'repeat' => 'none']);
        $this->get('/dashboard')->assertOk()->assertSee('Bills to pay')->assertSee('overdue by 1 day')->assertSee('class="count"', false);

        $this->post("/bills/{$bill->id}/pay");
        $this->get('/dashboard')->assertDontSee('Bills to pay')->assertDontSee('class="count"', false);
    }

    public function test_paid_bills_cannot_be_edited_and_other_users_bills_are_protected(): void
    {
        $bill = $this->bill();
        $this->post("/bills/{$bill->id}/pay");
        $this->put("/bills/{$bill->id}", $this->payload(['amount' => 1]))->assertSessionHasErrors('bill');

        $this->actingAs(User::factory()->create());
        $this->get("/bills/{$bill->id}/edit")->assertForbidden();
        $this->post("/bills/{$bill->id}/pay")->assertForbidden();
        $this->delete("/bills/{$bill->id}")->assertForbidden();
        $this->get('/bills')->assertOk()->assertDontSee('800.00');
    }

    public function test_a_bill_without_category_cannot_record_an_expense(): void
    {
        $own = $this->user->categories()->create(['name' => 'Net', 'type' => 'expense']);
        $bill = $this->bill(['category_id' => $own->id]);
        $this->delete("/categories/{$own->id}")->assertSessionHasNoErrors();

        $this->get('/bills')->assertOk()->assertSee('No category');
        $this->post("/bills/{$bill->id}/pay", ['account_id' => $this->bank->id])->assertSessionHasErrors('bill');
        $this->assertFalse($bill->fresh()->is_paid);
    }
}
