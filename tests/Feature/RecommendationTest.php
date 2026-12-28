<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\Recommendation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** R19: rule-based recommendations. */
class RecommendationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Account $account;
    private Category $food;
    private Category $rent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-15 12:00:00');
        $this->user = User::factory()->create();
        $this->account = $this->user->accounts()->create(['name' => 'Cash', 'type' => 'cash', 'opening_balance' => 0]);
        $this->food = Category::create(['name' => 'Food', 'type' => 'expense']);
        $this->rent = Category::create(['name' => 'Rent', 'type' => 'expense']);
        $this->actingAs($this->user);
    }

    private function spend(Category $category, float $amount, string $date = '2026-12-10')
    {
        return $this->user->transactions()->create(['account_id' => $this->account->id, 'category_id' => $category->id, 'type' => 'expense', 'amount' => $amount, 'date' => $date]);
    }

    /** @return array<string, string> type => message */
    private function tips(string $query = ''): array
    {
        return $this->get('/recommendations'.$query)->assertOk()->viewData('recommendations')->pluck('message', 'type')->all();
    }

    public function test_over_budget_names_the_biggest_subcategory(): void
    {
        $snacks = Category::create(['name' => 'Snacks', 'type' => 'expense', 'parent_id' => $this->food->id]);
        $this->user->budgets()->create(['category_id' => $this->food->id, 'month' => '2026-12', 'limit_amount' => 100]);

        $this->spend($this->food, 100);
        $this->assertSame([], $this->tips()); // exactly at the limit is not over it

        $this->spend($snacks, 20);
        $this->assertSame([Recommendation::OVERSPENT => 'Food: over the ৳100.00 budget by ৳20.00. Start with Snacks, where you spent ৳20.00.'], $this->tips());
    }

    public function test_goal_behind_schedule(): void
    {
        $goal = $this->user->savingsGoals()->create(['title' => 'Laptop', 'target_amount' => 1000, 'target_date' => '2027-03-25']); // 100 days
        $this->user->savingsGoals()->create(['title' => 'No date', 'target_amount' => 1000]);
        $this->assertSame([], $this->tips());

        $this->travelTo('2027-01-04 12:00:00'); // day 20, so 200 is expected
        $goal->contributions()->create(['account_id' => $this->account->id, 'amount' => 160, 'date' => '2027-01-01']);
        $this->assertSame([], $this->tips()); // less than 5% behind

        $goal->contributions()->first()->update(['amount' => 100]);
        $this->assertSame([Recommendation::GOAL_BEHIND => 'Laptop: you saved ৳100.00, but an even pace would be ৳200.00 by now. Save ৳300.00 a month to finish by 25 Mar 2027.'], $this->tips());

        $this->travelTo('2027-04-01 12:00:00');
        $this->assertStringContainsString('the target date (25 Mar 2027) has passed and ৳900.00 is still missing', $this->tips()[Recommendation::GOAL_BEHIND]);

        $goal->contributions()->create(['account_id' => $this->account->id, 'amount' => 900, 'date' => '2027-04-01']);
        $this->assertSame([], $this->tips());
    }

    public function test_high_share_needs_enough_expenses(): void
    {
        $this->spend($this->rent, 600);
        foreach ([90, 90, 90] as $amount) {
            $this->spend($this->food, $amount);
        }
        $this->assertSame([], $this->tips());

        $this->spend($this->food, 90);
        $this->assertSame([Recommendation::HIGH_SHARE => 'Rent takes 62.5% of your spending (৳600.00). Spending 10% less there would save ৳60.00.'], $this->tips());
    }

    public function test_read_mark_stays_when_numbers_change_and_old_tips_disappear(): void
    {
        $this->user->budgets()->create(['category_id' => $this->food->id, 'month' => '2026-12', 'limit_amount' => 100]);
        $expense = $this->spend($this->food, 150);
        $this->get('/dashboard')->assertOk()->assertSee('title="New recommendations">1<', false);

        $tip = Recommendation::sole();
        $this->put("/recommendations/{$tip->id}/read")->assertRedirect();
        $this->get('/dashboard')->assertDontSee('New recommendations');

        $expense->update(['amount' => 170]);
        $this->tips();
        $this->assertTrue($tip->fresh()->is_read);
        $this->assertStringContainsString('৳70.00', $tip->fresh()->message);

        $expense->delete();
        $this->assertSame([], $this->tips());
        $this->assertSame(0, Recommendation::count());
    }

    public function test_months_and_users_are_kept_apart(): void
    {
        $this->user->budgets()->create(['category_id' => $this->food->id, 'month' => '2026-11', 'limit_amount' => 100]);
        $this->spend($this->food, 150, '2026-11-10');
        $this->assertSame([], $this->tips());
        $this->assertCount(1, $this->tips('?month=2026-11'));
        $this->get('/recommendations?month=2027-05')->assertOk()->assertSee('December 2026');

        $tip = Recommendation::sole();
        $this->actingAs(User::factory()->create())->put("/recommendations/{$tip->id}/read")->assertForbidden();
        $this->assertSame([], $this->tips('?month=2026-11'));
    }
}
