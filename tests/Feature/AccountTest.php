<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transfer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** R2: accounts and running balances. */
class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_update_and_list_accounts(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/accounts', ['name' => 'bKash', 'type' => 'wallet', 'opening_balance' => 500])->assertRedirect('/accounts');
        $account = $user->accounts()->firstOrFail();

        $this->actingAs($user)->put("/accounts/{$account->id}", ['name' => 'bKash personal', 'type' => 'wallet', 'opening_balance' => 600])->assertRedirect('/accounts');

        $this->actingAs($user)->get('/accounts')->assertOk()->assertSee('bKash personal')->assertSee('600.00');
    }

    public function test_type_must_be_cash_bank_or_wallet(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/accounts', ['name' => 'X', 'type' => 'crypto', 'opening_balance' => 0])
            ->assertSessionHasErrors('type');
    }

    public function test_running_balance_includes_income_expenses_and_transfers(): void
    {
        $user = User::factory()->create();
        $cash = $user->accounts()->create(['name' => 'Cash', 'type' => 'cash', 'opening_balance' => 1000]);
        $bank = $user->accounts()->create(['name' => 'Bank', 'type' => 'bank', 'opening_balance' => 0]);
        $in = Category::create(['name' => 'Allowance', 'type' => 'income']);
        $out = Category::create(['name' => 'Food', 'type' => 'expense']);

        $user->transactions()->create(['account_id' => $cash->id, 'category_id' => $in->id, 'type' => 'income', 'amount' => 500, 'date' => now()]);
        $user->transactions()->create(['account_id' => $cash->id, 'category_id' => $out->id, 'type' => 'expense', 'amount' => 200.50, 'date' => now()]);
        $transfer = new Transfer(['from_account_id' => $cash->id, 'to_account_id' => $bank->id, 'amount' => 300, 'date' => now()]);
        $transfer->user_id = $user->id;
        $transfer->save();

        $this->assertEquals(999.50, $cash->currentBalance());
        $this->assertEquals(300.00, $bank->currentBalance());

        // The index page uses pre-loaded sums; it must show the same figure.
        $this->actingAs($user)->get('/accounts')->assertSee('999.50')->assertSee('1,299.50');
    }

    public function test_user_cannot_see_or_change_another_users_account(): void
    {
        $other = User::factory()->create()->accounts()->create(['name' => 'Secret', 'type' => 'bank', 'opening_balance' => 9]);
        $user = User::factory()->create();

        $this->actingAs($user)->get("/accounts/{$other->id}")->assertForbidden();
        $this->actingAs($user)->put("/accounts/{$other->id}", ['name' => 'X', 'type' => 'bank', 'opening_balance' => 0])->assertForbidden();
        $this->actingAs($user)->delete("/accounts/{$other->id}")->assertForbidden();
    }

    public function test_account_with_transactions_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $cash = $user->accounts()->create(['name' => 'Cash', 'type' => 'cash', 'opening_balance' => 0]);
        $cat = Category::create(['name' => 'Food', 'type' => 'expense']);
        $user->transactions()->create(['account_id' => $cash->id, 'category_id' => $cat->id, 'type' => 'expense', 'amount' => 10, 'date' => now()]);

        $this->actingAs($user)->delete("/accounts/{$cash->id}")->assertSessionHasErrors('account');
        $this->assertDatabaseHas('accounts', ['id' => $cash->id]);
    }

    public function test_empty_account_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $cash = $user->accounts()->create(['name' => 'Old', 'type' => 'cash', 'opening_balance' => 0]);

        $this->actingAs($user)->delete("/accounts/{$cash->id}")->assertRedirect('/accounts');
        $this->assertDatabaseMissing('accounts', ['id' => $cash->id]);
    }
}
