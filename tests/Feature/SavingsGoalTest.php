<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\User;
use App\Models\SavingsGoal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** R9: savings goals and contributions. */
class SavingsGoalTest extends TestCase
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

    private function goal(): SavingsGoal
    {
        return $this->user->savingsGoals()->create(['title' => 'Laptop', 'target_amount' => 6000, 'target_date' => '2027-03-15']);
    }

    private function contribute(SavingsGoal $goal, array $overrides = [])
    {
        return $this->actingAs($this->user)->post("/goals/{$goal->id}/contributions", array_merge([
            'account_id' => $this->bank->id, 'amount' => '1500', 'date' => '2026-12-15',
        ], $overrides));
    }

    public function test_user_can_add_view_edit_and_delete_a_goal(): void
    {
        $this->actingAs($this->user)->get('/goals/create')->assertOk();
        $this->post('/goals', ['title' => 'Laptop', 'target_amount' => 6000, 'target_date' => '2027-03-15'])->assertSessionHasNoErrors();
        $goal = SavingsGoal::firstOrFail();

        $this->get('/goals')->assertOk()->assertSee('Laptop');
        $this->get("/goals/{$goal->id}")->assertOk()->assertSee('2,000.00'); // 6000 over 3 months
        $this->get("/goals/{$goal->id}/edit")->assertOk();
        $this->put("/goals/{$goal->id}", ['title' => 'Phone', 'target_amount' => 3000, 'target_date' => ''])->assertSessionHasNoErrors();
        $this->assertSame('Phone', $goal->fresh()->title);
        $this->get("/goals/{$goal->id}")->assertOk();

        $this->delete("/goals/{$goal->id}")->assertRedirect('/goals');
        $this->assertDatabaseCount('savings_goals', 0);
    }

    public function test_contribution_leaves_the_account_and_raises_the_progress(): void
    {
        $goal = $this->goal();
        $this->contribute($goal)->assertSessionHasNoErrors();

        $this->assertSame(1500.0, $goal->savedAmount());
        $this->assertSame(25.0, $goal->progress());
        $this->assertSame(8500.0, $this->bank->fresh()->currentBalance());
        $this->assertDatabaseCount('transactions', 0);

        foreach (['/goals', '/accounts', '/dashboard'] as $page) {
            $this->get($page)->assertOk();
        }
        $this->get('/dashboard')->assertSee('8,500.00');

        $this->contribute($goal, ['amount' => 4500])->assertSessionHas('success', 'Contribution added. You reached this goal!');
        $this->assertTrue($goal->isReached());
    }

    public function test_removing_money_from_a_goal_returns_it_to_the_account(): void
    {
        $goal = $this->goal();
        $this->contribute($goal);
        $this->contribute($goal, ['amount' => 1000]);

        $this->delete("/goals/{$goal->id}/contributions/{$goal->contributions()->first()->id}")->assertRedirect();
        $this->assertSame(9000.0, $this->bank->fresh()->currentBalance());

        $this->delete("/goals/{$goal->id}");
        $this->assertSame(10000.0, $this->bank->fresh()->currentBalance());
    }

    public function test_wrong_contributions_are_refused(): void
    {
        $goal = $this->goal();
        $this->contribute($goal, ['amount' => 10001])->assertSessionHasErrors('amount');
        $this->contribute($goal, ['amount' => 0])->assertSessionHasErrors('amount');
        $this->contribute($goal, ['date' => '2026-12-16'])->assertSessionHasErrors('date');
        $this->contribute($goal, ['account_id' => 999])->assertSessionHasErrors('account_id');
        $this->assertDatabaseCount('goal_contributions', 0);
    }

    public function test_an_expired_goal_can_still_be_edited(): void
    {
        $goal = $this->goal();
        $this->travelTo('2027-05-01');

        $this->actingAs($this->user)->get('/goals')->assertOk()->assertSee('The date has passed');
        $this->put("/goals/{$goal->id}", ['title' => 'Laptop 2', 'target_amount' => 6000, 'target_date' => '2027-03-15'])->assertSessionHasNoErrors();
        $this->put("/goals/{$goal->id}", ['title' => 'Laptop 2', 'target_amount' => 6000, 'target_date' => '2027-03-16'])->assertSessionHasErrors('target_date');
    }

    public function test_other_users_goals_are_protected(): void
    {
        $goal = $this->goal();
        $this->contribute($goal);
        $other = User::factory()->create();
        $cash = $other->accounts()->create(['name' => 'Cash', 'type' => 'cash', 'opening_balance' => 500]);
        $this->actingAs($other);

        $this->get("/goals/{$goal->id}")->assertForbidden();
        $this->post("/goals/{$goal->id}/contributions", ['account_id' => $cash->id, 'amount' => 5, 'date' => '2026-12-15'])->assertForbidden();
        $this->delete("/goals/{$goal->id}")->assertForbidden();

        // A contribution can only be removed through its own goal.
        $mine = $other->savingsGoals()->create(['title' => 'Trip', 'target_amount' => 100]);
        $this->delete("/goals/{$mine->id}/contributions/{$goal->contributions()->first()->id}")->assertNotFound();
        $this->assertDatabaseCount('goal_contributions', 1);
    }

    public function test_an_account_used_by_a_goal_cannot_be_deleted(): void
    {
        $this->contribute($this->goal());
        $this->delete("/accounts/{$this->bank->id}")->assertSessionHasErrors('account');
        $this->assertDatabaseCount('accounts', 1);
    }
}
