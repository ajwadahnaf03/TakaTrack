<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\User;
use App\Models\Budget;
use App\Services\BudgetMonitorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** R7: monthly budgets. R8: warnings at 80% and 100%. */
class BudgetTest extends TestCase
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
        return array_merge(['category_id' => $this->food->id, 'month' => '2026-12', 'limit_amount' => '1000'], $overrides);
    }

    private function spend(float $amount, ?Category $category = null, string $date = '2026-12-10')
    {
        return $this->actingAs($this->user)->post('/transactions', [
            'type' => 'expense', 'amount' => $amount, 'date' => $date,
            'account_id' => $this->bank->id, 'category_id' => ($category ?? $this->food)->id,
        ])->assertSessionHasNoErrors();
    }

    public function test_user_can_add_view_edit_and_delete_a_budget(): void
    {
        $this->actingAs($this->user)->get('/budgets/create')->assertOk();
        $this->post('/budgets', $this->payload())->assertRedirect('/budgets?month=2026-12');
        $budget = Budget::firstOrFail();

        $this->get('/budgets')->assertOk()->assertSee('Food')->assertSee('1,000.00');
        $this->get("/budgets/{$budget->id}/edit")->assertOk();
        $this->put("/budgets/{$budget->id}", $this->payload(['limit_amount' => 1500]))->assertSessionHasNoErrors();
        $this->assertEquals(1500, $budget->fresh()->limit_amount);

        $this->delete("/budgets/{$budget->id}")->assertRedirect();
        $this->assertDatabaseCount('budgets', 0);
    }

    public function test_only_one_budget_per_expense_category_and_month(): void
    {
        $income = Category::create(['name' => 'Salary', 'type' => 'income']);
        $this->actingAs($this->user)->post('/budgets', $this->payload())->assertSessionHasNoErrors();
        $this->post('/budgets', $this->payload())->assertSessionHasErrors('category_id');
        $this->post('/budgets', $this->payload(['category_id' => $income->id]))->assertSessionHasErrors('category_id');
        $this->post('/budgets', $this->payload(['month' => '2026-13']))->assertSessionHasErrors('month');
        $this->post('/budgets', $this->payload(['month' => '2027-01']))->assertSessionHasNoErrors();
        $this->actingAs(User::factory()->create())->post('/budgets', $this->payload())->assertSessionHasNoErrors();
    }

    public function test_last_months_budgets_can_be_copied_without_overwriting(): void
    {
        $bus = Category::create(['name' => 'Bus', 'type' => 'expense']);
        $this->user->budgets()->create($this->payload(['month' => '2026-11', 'limit_amount' => 800]));
        $this->user->budgets()->create($this->payload(['month' => '2026-11', 'limit_amount' => 300, 'category_id' => $bus->id]));
        $this->user->budgets()->create($this->payload());

        $this->actingAs($this->user)->get('/budgets')->assertSee('Copy last month');
        $this->post('/budgets/copy', ['month' => '2026-12'])->assertRedirect('/budgets?month=2026-12');

        $this->assertEquals([$this->food->id => 1000, $bus->id => 300],
            $this->user->budgets()->where('month', '2026-12')->pluck('limit_amount', 'category_id')->all());
    }

    public function test_warnings_start_at_80_and_at_100_percent(): void
    {
        $this->user->budgets()->create($this->payload());

        $this->spend(799.99)->assertSessionMissing('warning');
        $this->get('/dashboard')->assertOk()->assertDontSee('Budget warnings');

        $this->spend(0.01)->assertSessionHas('warning', 'Food: 80% of the ৳1,000.00 budget is used.');
        $this->get('/dashboard')->assertSee('Budget warnings')->assertSee('80% of the');

        $this->spend(200)->assertSessionHas('warning', 'Food: the ৳1,000.00 budget is fully used.');
        $this->spend(50)->assertSessionHas('warning', 'Food: over the ৳1,000.00 budget by ৳50.00.');
        $this->get('/budgets/status')->assertOk()->assertSee('105%')->assertSee('progress reached', false);
    }

    public function test_subcategories_count_but_other_months_income_and_users_do_not(): void
    {
        $snacks = Category::create(['name' => 'Snacks', 'type' => 'expense', 'parent_id' => $this->food->id]);
        $budget = $this->user->budgets()->create($this->payload());

        $this->spend(100);
        $this->spend(50, $snacks);
        $this->spend(900, null, '2026-11-30');

        $other = User::factory()->create();
        $cash = $other->accounts()->create(['name' => 'Cash', 'type' => 'cash', 'opening_balance' => 0]);
        $other->transactions()->create(['account_id' => $cash->id, 'category_id' => $this->food->id, 'type' => 'expense', 'amount' => 700, 'date' => '2026-12-10']);

        $this->assertSame(150.0, $budget->spent());
        $this->assertCount(0, app(BudgetMonitorService::class)->alerts($this->user, '2026-12'));
    }

    public function test_other_users_budgets_are_protected(): void
    {
        $budget = $this->user->budgets()->create($this->payload());
        $this->actingAs(User::factory()->create());

        $this->get("/budgets/{$budget->id}/edit")->assertForbidden();
        $this->put("/budgets/{$budget->id}", $this->payload())->assertForbidden();
        $this->delete("/budgets/{$budget->id}")->assertForbidden();
        $this->get('/budgets?month=2026-12')->assertDontSee('1,000.00');
    }
}
