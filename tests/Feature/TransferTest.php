<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** R4: transfers between accounts. */
class TransferTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Account $bank;
    private Account $bkash;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->bank = $this->user->accounts()->create(['name' => 'Bank', 'type' => 'bank', 'opening_balance' => 1000]);
        $this->bkash = $this->user->accounts()->create(['name' => 'bKash', 'type' => 'wallet', 'opening_balance' => 0]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'from_account_id' => $this->bank->id,
            'to_account_id' => $this->bkash->id,
            'amount' => '400',
            'date' => now()->toDateString(),
            'note' => 'Top up',
        ], $overrides);
    }

    public function test_transfer_moves_money_without_being_income_or_expense(): void
    {
        $this->actingAs($this->user)->post('/transfers', $this->payload())->assertRedirect('/transfers');

        $this->assertSame(600.0, $this->bank->fresh()->currentBalance());
        $this->assertSame(400.0, $this->bkash->fresh()->currentBalance());
        $this->assertDatabaseCount('transactions', 0);

        $this->get('/transfers')->assertOk()->assertSee('Top up')->assertSee('400.00');
        $this->get('/transfers/create')->assertOk();
        $this->get("/accounts/{$this->bank->id}")->assertOk()->assertSee('400.00');
    }

    public function test_transfer_needs_two_different_accounts_and_enough_money(): void
    {
        $this->actingAs($this->user)->post('/transfers', $this->payload(['to_account_id' => $this->bank->id]))->assertSessionHasErrors('to_account_id');
        $this->post('/transfers', $this->payload(['amount' => 1000.01]))->assertSessionHasErrors('amount');
        $this->post('/transfers', $this->payload(['amount' => 0]))->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('transfers', 0);
    }

    public function test_user_cannot_use_or_delete_what_belongs_to_someone_else(): void
    {
        $transfer = $this->user->transfers()->create($this->payload());
        $other = User::factory()->create();
        $account = $other->accounts()->create(['name' => 'Mine', 'type' => 'cash', 'opening_balance' => 500]);

        $this->actingAs($other)->post('/transfers', $this->payload(['to_account_id' => $account->id]))->assertSessionHasErrors('from_account_id');
        $this->delete("/transfers/{$transfer->id}")->assertForbidden();
        $this->get('/transfers')->assertOk()->assertDontSee('Top up');
    }

    public function test_deleting_a_transfer_restores_the_balances(): void
    {
        $transfer = $this->user->transfers()->create($this->payload());

        $this->actingAs($this->user)->delete("/transfers/{$transfer->id}")->assertRedirect('/transfers');

        $this->assertSame(1000.0, $this->bank->fresh()->currentBalance());
        $this->assertSame(0.0, $this->bkash->fresh()->currentBalance());
    }
}
