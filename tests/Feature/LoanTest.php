<?php

namespace Tests\Feature;

use App\Models\DebtLoan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** R11: loans and debts. */
class LoanTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-15 12:00:00');
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    private function loan(array $overrides = []): DebtLoan
    {
        $this->post('/loans', array_merge([
            'person_name' => 'Rafi', 'direction' => 'lent', 'principal' => '1000', 'due_date' => '2026-12-31', 'note' => 'books',
        ], $overrides))->assertSessionHasNoErrors();

        return DebtLoan::latest('id')->first();
    }

    public function test_user_can_add_view_edit_and_delete_a_loan(): void
    {
        $this->get('/loans/create')->assertOk();
        $loan = $this->loan();

        $this->get('/loans')->assertOk()->assertSee('Rafi')->assertSee('You lent');
        $this->get("/loans/{$loan->id}")->assertOk()->assertSee('1,000.00');
        $this->get("/loans/{$loan->id}/edit")->assertOk();

        $this->put("/loans/{$loan->id}", ['person_name' => 'Nadia', 'direction' => 'borrowed', 'principal' => 1200])->assertSessionHasNoErrors();
        $this->assertSame('Nadia', $loan->fresh()->person_name);

        $this->delete("/loans/{$loan->id}")->assertRedirect('/loans');
        $this->assertDatabaseCount('debt_loans', 0);
    }

    public function test_repayments_reduce_the_loan_and_close_it(): void
    {
        $loan = $this->loan();

        $this->post("/loans/{$loan->id}/repayments", ['amount' => '400.50', 'date' => '2026-12-10'])->assertSessionHasNoErrors();
        $this->assertSame(599.5, $loan->fresh()->remaining());
        $this->assertSame('open', $loan->fresh()->status);

        $this->post("/loans/{$loan->id}/repayments", ['amount' => '600', 'date' => '2026-12-10'])->assertSessionHasErrors('amount');
        $this->post("/loans/{$loan->id}/repayments", ['amount' => '599.50', 'date' => '2026-12-11'])->assertSessionHasNoErrors();
        $this->assertSame('closed', $loan->fresh()->status);
        $this->get('/loans')->assertOk()->assertSee('Fully repaid');

        // Removing a repayment opens the loan again.
        $repayment = $loan->repayments()->latest('id')->first();
        $this->delete("/loans/{$loan->id}/repayments/{$repayment->id}")->assertSessionHasNoErrors();
        $this->assertSame('open', $loan->fresh()->status);
    }

    public function test_amount_cannot_be_less_than_what_was_repaid(): void
    {
        $loan = $this->loan();
        $this->post("/loans/{$loan->id}/repayments", ['amount' => 400, 'date' => '2026-12-10']);

        $data = ['person_name' => 'Rafi', 'direction' => 'lent'];
        $this->put("/loans/{$loan->id}", $data + ['principal' => 399])->assertSessionHasErrors('principal');
        $this->put("/loans/{$loan->id}", $data + ['principal' => 400])->assertSessionHasNoErrors();
        $this->assertSame('closed', $loan->fresh()->status);
    }

    public function test_overdue_loans_are_flagged_only_after_the_due_date(): void
    {
        $loan = $this->loan(['due_date' => '2026-12-15']);
        $this->assertFalse($loan->isOverdue());
        $this->get('/loans')->assertDontSee('Overdue');

        $this->travelTo('2026-12-16 00:00:01');
        $this->assertTrue($loan->isOverdue());
        $this->get('/loans')->assertSee('Overdue')->assertSee('1 loan is overdue');

        $this->post("/loans/{$loan->id}/repayments", ['amount' => 1000, 'date' => '2026-12-16']);
        $this->assertFalse($loan->fresh()->isOverdue());
    }

    public function test_totals_keep_lent_and_borrowed_apart(): void
    {
        $this->loan(['principal' => 1000]);
        $this->loan(['principal' => 300, 'direction' => 'borrowed', 'due_date' => null]);

        $this->get('/loans')->assertViewHas('toReceive', 1000.0)->assertViewHas('toPay', 300.0);
    }

    public function test_other_users_cannot_touch_a_loan(): void
    {
        $loan = $this->loan();
        $this->post("/loans/{$loan->id}/repayments", ['amount' => 100, 'date' => '2026-12-10']);
        $repayment = $loan->repayments()->first();

        $this->actingAs(User::factory()->create());
        $this->get("/loans/{$loan->id}")->assertForbidden();
        $this->get("/loans/{$loan->id}/edit")->assertForbidden();
        $this->put("/loans/{$loan->id}", ['person_name' => 'X', 'direction' => 'lent', 'principal' => 1])->assertForbidden();
        $this->post("/loans/{$loan->id}/repayments", ['amount' => 1, 'date' => '2026-12-10'])->assertForbidden();
        $this->delete("/loans/{$loan->id}/repayments/{$repayment->id}")->assertForbidden();
        $this->delete("/loans/{$loan->id}")->assertForbidden();
        $this->get('/loans')->assertDontSee('Rafi');
    }
}
