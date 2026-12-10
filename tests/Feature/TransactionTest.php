<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** R3: income and expense tracking. */
class TransactionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Account $cash;
    private Category $food;
    private Category $allowance;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->cash = $this->user->accounts()->create(['name' => 'Cash', 'type' => 'cash', 'opening_balance' => 0]);
        $this->food = Category::create(['name' => 'Food', 'type' => 'expense']);
        $this->allowance = Category::create(['name' => 'Allowance', 'type' => 'income']);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'type' => 'expense',
            'amount' => '120.50',
            'date' => now()->toDateString(),
            'account_id' => $this->cash->id,
            'category_id' => $this->food->id,
            'note' => 'Lunch',
        ], $overrides);
    }

    public function test_user_can_add_view_edit_and_delete_a_transaction(): void
    {
        $this->actingAs($this->user)->post('/transactions', $this->payload())->assertRedirect('/transactions');
        $t = $this->user->transactions()->firstOrFail();

        $this->actingAs($this->user)->get('/transactions')->assertOk()->assertSee('Lunch')->assertSee('120.50');

        $this->actingAs($this->user)->put("/transactions/{$t->id}", $this->payload(['amount' => 99, 'note' => 'Dinner']))->assertRedirect();
        $this->assertDatabaseHas('transactions', ['id' => $t->id, 'note' => 'Dinner', 'amount' => 99]);

        $this->actingAs($this->user)->delete("/transactions/{$t->id}")->assertRedirect();
        $this->assertDatabaseMissing('transactions', ['id' => $t->id]);
    }

    public function test_amount_must_be_positive(): void
    {
        $this->actingAs($this->user)->post('/transactions', $this->payload(['amount' => 0]))->assertSessionHasErrors('amount');
        $this->actingAs($this->user)->post('/transactions', $this->payload(['amount' => -5]))->assertSessionHasErrors('amount');
    }

    public function test_category_type_must_match_transaction_type(): void
    {
        $this->actingAs($this->user)
            ->post('/transactions', $this->payload(['type' => 'income', 'category_id' => $this->food->id]))
            ->assertSessionHasErrors('category_id');

        $this->actingAs($this->user)
            ->post('/transactions', $this->payload(['type' => 'income', 'category_id' => $this->allowance->id]))
            ->assertSessionHasNoErrors();
    }

    public function test_cannot_use_another_users_account_or_category(): void
    {
        $other = User::factory()->create();
        $theirAccount = $other->accounts()->create(['name' => 'Theirs', 'type' => 'cash', 'opening_balance' => 0]);
        $theirCategory = $other->categories()->create(['name' => 'Theirs', 'type' => 'expense']);

        $this->actingAs($this->user)->post('/transactions', $this->payload(['account_id' => $theirAccount->id]))->assertSessionHasErrors('account_id');
        $this->actingAs($this->user)->post('/transactions', $this->payload(['category_id' => $theirCategory->id]))->assertSessionHasErrors('category_id');
    }

    public function test_cannot_edit_or_delete_another_users_transaction(): void
    {
        $this->actingAs($this->user)->post('/transactions', $this->payload());
        $t = $this->user->transactions()->firstOrFail();
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get("/transactions/{$t->id}/edit")->assertForbidden();
        $this->actingAs($intruder)->delete("/transactions/{$t->id}")->assertForbidden();
    }

    public function test_index_shows_only_the_selected_month_with_totals(): void
    {
        $this->actingAs($this->user)->post('/transactions', $this->payload(['note' => 'This month', 'amount' => 100]));
        $this->actingAs($this->user)->post('/transactions', $this->payload(['note' => 'Last month', 'date' => now()->subMonthNoOverflow()->toDateString()]));
        $this->actingAs($this->user)->post('/transactions', $this->payload(['type' => 'income', 'category_id' => $this->allowance->id, 'amount' => 500, 'note' => 'Pocket money']));

        $this->actingAs($this->user)->get('/transactions')
            ->assertSee('This month')->assertDontSee('Last month')
            ->assertSee('In ৳500.00', false)->assertSee('Out ৳100.00', false);
    }

    public function test_transaction_changes_account_balance(): void
    {
        $this->actingAs($this->user)->post('/transactions', $this->payload(['amount' => 200]));
        $this->actingAs($this->user)->post('/transactions', $this->payload(['type' => 'income', 'category_id' => $this->allowance->id, 'amount' => 1000]));

        $this->assertEquals(800.00, $this->cash->currentBalance());
    }
}
