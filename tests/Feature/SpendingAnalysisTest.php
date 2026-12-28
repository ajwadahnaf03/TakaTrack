<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** R16 category analysis and R17 period comparison. */
class SpendingAnalysisTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Category $food;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-15 12:00:00');
        $this->user = User::factory()->create();
        $account = $this->user->accounts()->create(['name' => 'Cash', 'type' => 'cash', 'opening_balance' => 0]);

        $this->food = Category::create(['name' => 'Food', 'type' => 'expense']);
        $snacks = Category::create(['name' => 'Snacks', 'type' => 'expense', 'parent_id' => $this->food->id]);
        $rent = Category::create(['name' => 'Rent', 'type' => 'expense']);
        $salary = Category::create(['name' => 'Salary', 'type' => 'income']);

        foreach ([
            [$this->food, 100, '2026-12-01'], [$snacks, 200, '2026-12-15'], [$rent, 700, '2026-12-05'], [$salary, 5000, '2026-12-01'],
            [$this->food, 400, '2026-11-30'], [$this->food, 50, '2026-10-01'], [$rent, 999, '2026-09-30'],
        ] as [$category, $amount, $date]) {
            $this->user->transactions()->create(['account_id' => $account->id, 'category_id' => $category->id, 'type' => $category->type, 'amount' => $amount, 'date' => $date]);
        }
    }

    public function test_analysis_adds_up_categories_and_months(): void
    {
        $page = $this->actingAs($this->user)->get('/reports/analysis?range=3')->assertOk();

        $this->assertSame(1450.0, $page->viewData('total'));
        $this->assertSame(['2026-10' => 50.0, '2026-11' => 400.0, '2026-12' => 1000.0], $page->viewData('monthTotals'));
        $food = $page->viewData('rows')->firstWhere('name', 'Food');
        $this->assertSame([750.0, 51.7], [$food['amount'], $food['percent']]);
        $this->assertSame(['2026-10' => 50.0, '2026-11' => 400.0, '2026-12' => 300.0], $food['months']);
    }

    public function test_one_category_is_split_into_subcategories(): void
    {
        $rows = $this->actingAs($this->user)->get('/reports/analysis?range=3&category='.$this->food->id)->assertOk()->viewData('rows');

        $this->assertSame(['Food (no subcategory)' => 550.0, 'Snacks' => 200.0], $rows->pluck('amount', 'name')->all());
    }

    public function test_more_than_five_categories_are_grouped_as_other_in_the_chart_only(): void
    {
        $account = $this->user->accounts()->first();
        foreach (range(1, 6) as $i) {
            $category = Category::create(['name' => "C$i", 'type' => 'expense']);
            $this->user->transactions()->create(['account_id' => $account->id, 'category_id' => $category->id, 'type' => 'expense', 'amount' => $i, 'date' => '2026-12-02']);
        }
        $page = $this->actingAs($this->user)->get('/reports/analysis?range=3')->assertOk();

        $this->assertCount(8, $page->viewData('rows'));
        $series = $page->viewData('trendChart')['series'];
        $this->assertCount(6, $series);
        $this->assertSame(['Other', [0.0, 0.0, 6.0]], [$series[5]['name'], $series[5]['values']]);
    }

    public function test_wrong_input_and_empty_data_do_not_break_the_page(): void
    {
        $this->actingAs($this->user)->get('/reports/analysis?range=99&month=abc&category=0')->assertOk()->assertViewHas('range', 6)->assertViewHas('month', '2026-12');
        $this->actingAs(User::factory()->create())->get('/reports/analysis')->assertOk()->assertSee('No expenses')->assertDontSee('700.00');
    }

    public function test_compare_shows_last_month_and_this_month_first(): void
    {
        $result = $this->actingAs($this->user)->get('/reports/compare')->assertOk()->assertSee('not over yet')->viewData('result');

        $this->assertSame(['a' => 400.0, 'b' => 1000.0, 'diff' => 600.0, 'percent' => 150.0], $result['expense']);
        $this->assertSame(['a' => -400.0, 'b' => 4000.0, 'diff' => 4400.0, 'percent' => null], $result['net']);
        // 30 days in November, 15 days of December so far.
        $this->assertSame([13.33, 66.67], [$result['perDay']['a'], $result['perDay']['b']]);
        $this->assertSame(['name' => 'Rent', 'a' => 0.0, 'b' => 700.0, 'diff' => 700.0, 'percent' => null], $result['expenseRows'][0]);
        $this->assertSame(['name' => 'Food', 'a' => 400.0, 'b' => 300.0, 'diff' => -100.0, 'percent' => -25.0], $result['expenseRows'][1]);
    }

    public function test_compare_custom_dates_includes_both_end_days(): void
    {
        $result = $this->actingAs($this->user)
            ->get('/reports/compare?mode=dates&from_a=2026-09-30&to_a=2026-10-01&from_b=2026-12-15&to_b=2026-12-15')->assertOk()->viewData('result');

        $this->assertSame([1049.0, 200.0], [$result['expense']['a'], $result['expense']['b']]);
        $this->assertSame([524.5, 200.0], [$result['perDay']['a'], $result['perDay']['b']]);
    }

    public function test_compare_explains_wrong_dates(): void
    {
        $this->actingAs($this->user);
        $this->get('/reports/compare?mode=dates&from_a=2026-10-05&to_a=2026-10-01')->assertOk()
            ->assertSee('The end date must be after the start date.')->assertSee('Choose this date.')->assertViewHas('result', null);
        $this->get('/reports/compare?month_a=2026-99&month_b[]=x')->assertOk()->assertViewHas('result', null);
    }
}
