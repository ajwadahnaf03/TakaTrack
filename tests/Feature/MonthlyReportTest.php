<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** R15: monthly report and PDF. */
class MonthlyReportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-15 12:00:00');
        $this->user = User::factory()->create();
        $account = $this->user->accounts()->create(['name' => 'Cash', 'type' => 'cash', 'opening_balance' => 0]);

        $food = Category::create(['name' => 'Food', 'type' => 'expense']);
        $snacks = Category::create(['name' => 'Snacks', 'type' => 'expense', 'parent_id' => $food->id]);
        $rent = Category::create(['name' => 'Rent', 'type' => 'expense']);
        $salary = Category::create(['name' => 'Tuition', 'type' => 'income']);

        foreach ([
            [$salary, 10000, '2026-12-01'], [$food, 1000, '2026-12-02'], [$snacks, 500, '2026-12-31'],
            [$rent, 4500, '2026-12-05'], [$rent, 777, '2026-11-30'], [$rent, 888, '2027-01-01'],
        ] as [$category, $amount, $date]) {
            $this->user->transactions()->create(['account_id' => $account->id, 'category_id' => $category->id, 'type' => $category->type, 'amount' => $amount, 'date' => $date]);
        }
        $this->user->budgets()->create(['category_id' => $food->id, 'month' => '2026-12', 'limit_amount' => 1500]);
    }

    public function test_report_adds_up_one_month(): void
    {
        $page = $this->actingAs($this->user)->get('/reports/monthly')->assertOk()->assertSee('December 2026');

        $this->assertSame([10000.0, 6000.0, 4000.0, 40.0], [$page->viewData('income'), $page->viewData('expense'), $page->viewData('net'), $page->viewData('savedPercent')]);
        // Snacks counts under Food.
        $this->assertSame([
            ['name' => 'Rent', 'amount' => 4500.0, 'percent' => 75.0],
            ['name' => 'Food', 'amount' => 1500.0, 'percent' => 25.0],
        ], $page->viewData('expenseByCategory')->all());
        $this->assertSame('reached', $page->viewData('budgets')[0]['level']);
    }

    public function test_other_months_empty_months_and_wrong_months_work(): void
    {
        $this->actingAs($this->user);
        $this->get('/reports/monthly?month=2026-11')->assertOk()->assertViewHas('expense', 777.0)->assertViewHas('savedPercent', null);
        $this->get('/reports/monthly?month=2020-01')->assertOk()->assertSee('No expenses this month.');
        $this->get('/reports/monthly?month=2026-13')->assertOk()->assertSee('December 2026');
        $this->get('/reports/monthly/pdf?month=2020-01')->assertOk();
    }

    public function test_pdf_can_be_downloaded(): void
    {
        $response = $this->actingAs($this->user)->get('/reports/monthly/pdf?month=2026-12')->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertDownload('TakaTrack-report-2026-12.pdf');

        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_a_user_only_sees_their_own_numbers(): void
    {
        $this->get('/reports/monthly')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/reports/monthly')->assertOk()->assertViewHas('income', 0.0)->assertDontSee('Rent');
    }
}
