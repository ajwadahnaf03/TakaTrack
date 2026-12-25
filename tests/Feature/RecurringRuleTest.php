<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\User;
use App\Models\RecurringRule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** R6: recurring transactions. */
class RecurringRuleTest extends TestCase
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
            'type' => 'expense', 'amount' => '500', 'account_id' => $this->bank->id, 'category_id' => $this->food->id,
            'frequency' => 'monthly', 'next_run' => '2026-12-20', 'end_date' => null, 'note' => 'Mess rent',
        ], $overrides);
    }

    private function dates(): array
    {
        return $this->user->transactions()->orderBy('date')->get()->map(fn ($t) => $t->date->toDateString())->all();
    }

    public function test_user_can_add_view_edit_and_delete_a_rule(): void
    {
        $this->actingAs($this->user)->get('/recurring/create')->assertOk();
        $this->post('/recurring', $this->payload())->assertRedirect('/recurring');
        $rule = $this->user->recurringRules()->firstOrFail();
        $this->assertDatabaseCount('transactions', 0); // not due yet

        $this->get('/recurring')->assertOk()->assertSee('Mess rent')->assertSee('20 Dec 2026');
        $this->get("/recurring/{$rule->id}/edit")->assertOk();
        $this->put("/recurring/{$rule->id}", $this->payload(['amount' => 650]))->assertRedirect('/recurring');
        $this->assertEquals(650, $rule->fresh()->amount);

        $this->delete("/recurring/{$rule->id}")->assertRedirect('/recurring');
        $this->assertDatabaseCount('recurring_rules', 0);
    }

    public function test_command_creates_the_transaction_once_on_the_due_date(): void
    {
        $this->actingAs($this->user)->post('/recurring', $this->payload());

        $this->travelTo('2026-12-20 00:05:00');
        $this->artisan('recurring:generate')->assertSuccessful();
        $this->artisan('recurring:generate')->assertSuccessful();

        $this->assertSame(['2026-12-20'], $this->dates());
        $this->assertSame('2027-01-20', RecurringRule::first()->next_run->toDateString());
        $this->assertSame(9500.0, $this->bank->fresh()->currentBalance());
        $this->get('/transactions')->assertOk()->assertSee('Auto');
    }

    public function test_missed_entries_are_created_with_their_own_dates_until_the_end_date(): void
    {
        $this->actingAs($this->user)->post('/recurring', $this->payload([
            'frequency' => 'weekly', 'next_run' => '2026-11-20', 'end_date' => '2026-12-04',
        ]));

        $this->assertSame(['2026-11-20', '2026-11-27', '2026-12-04'], $this->dates());
        $this->assertTrue(RecurringRule::first()->isFinished());
        $this->get('/recurring')->assertSee('Finished');
    }

    public function test_a_rule_for_the_31st_returns_to_the_31st_after_a_short_month(): void
    {
        $this->actingAs($this->user)->post('/recurring', $this->payload(['next_run' => '2026-12-31']));

        $this->travelTo('2027-04-30 00:05:00');
        $this->artisan('recurring:generate');

        $this->assertSame(['2026-12-31', '2027-01-31', '2027-02-28', '2027-03-31', '2027-04-30'], $this->dates());
    }

    public function test_the_button_only_creates_the_users_own_entries(): void
    {
        $this->actingAs($this->user)->post('/recurring', $this->payload());
        $this->travelTo('2026-12-21 09:00:00');

        $this->actingAs(User::factory()->create())->post('/recurring/generate')->assertRedirect('/recurring');
        $this->assertDatabaseCount('transactions', 0);

        $this->actingAs($this->user)->post('/recurring/generate')->assertRedirect('/recurring');
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_wrong_data_and_other_users_are_refused(): void
    {
        $income = Category::create(['name' => 'Salary', 'type' => 'income']);
        $this->actingAs($this->user)->post('/recurring', $this->payload(['category_id' => $income->id]))->assertSessionHasErrors('category_id');
        $this->post('/recurring', $this->payload(['frequency' => 'hourly']))->assertSessionHasErrors('frequency');
        $this->post('/recurring', $this->payload(['end_date' => '2026-12-01']))->assertSessionHasErrors('end_date');

        $this->post('/recurring', $this->payload());
        $rule = RecurringRule::firstOrFail();
        $this->actingAs(User::factory()->create());
        $this->get("/recurring/{$rule->id}/edit")->assertForbidden();
        $this->put("/recurring/{$rule->id}", $this->payload(['account_id' => $this->bank->id]))->assertSessionHasErrors('account_id');
        $this->delete("/recurring/{$rule->id}")->assertForbidden();
    }

    public function test_account_and_category_in_use_cannot_be_deleted(): void
    {
        $own = $this->user->categories()->create(['name' => 'Rent', 'type' => 'expense']);
        $this->actingAs($this->user)->post('/recurring', $this->payload(['category_id' => $own->id]));

        $this->delete("/categories/{$own->id}")->assertSessionHasErrors('category');
        $this->delete("/accounts/{$this->bank->id}")->assertSessionHasErrors('account');
        $this->assertDatabaseCount('recurring_rules', 1);
    }
}
