<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** R5: search and filter transactions. */
class TransactionSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Account $cash;
    private Account $bank;
    private Category $food;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-15 12:00:00');
        $this->user = User::factory()->create();
        $this->cash = $this->user->accounts()->create(['name' => 'Cash', 'type' => 'cash', 'opening_balance' => 0]);
        $this->bank = $this->user->accounts()->create(['name' => 'Bank', 'type' => 'bank', 'opening_balance' => 0]);
        $this->food = Category::create(['name' => 'Food', 'type' => 'expense']);
        $snacks = Category::create(['name' => 'Snacks', 'type' => 'expense', 'parent_id' => $this->food->id]);
        $bus = Category::create(['name' => 'Bus', 'type' => 'expense']);
        $salary = Category::create(['name' => 'Salary', 'type' => 'income']);

        $this->add($this->food, 200, '2026-10-05', 'NoteLunch');
        $this->add($snacks, 50, '2026-11-10', 'NoteSingara');
        $this->add($bus, 30, '2026-12-01', 'NoteUttara');
        $this->add($salary, 9000, '2026-12-02', 'NotePay', $this->bank);
    }

    private function add(Category $category, float $amount, string $date, string $note, ?Account $account = null): void
    {
        $this->user->transactions()->create([
            'account_id' => ($account ?? $this->cash)->id, 'category_id' => $category->id,
            'type' => $category->type, 'amount' => $amount, 'date' => $date, 'note' => $note,
        ]);
    }

    /** Asserts that exactly these notes are listed. */
    private function assertFinds(array $filters, array $notes): void
    {
        $response = $this->actingAs($this->user)->get('/transactions?'.http_build_query($filters))->assertOk();
        $this->assertEqualsCanonicalizing($notes, $response->viewData('transactions')->pluck('note')->all());
    }

    public function test_without_filters_only_the_month_is_listed(): void
    {
        $this->assertFinds([], ['NoteUttara', 'NotePay']);
        $this->assertFinds(['month' => '2026-10', 'sort' => 'highest'], ['NoteLunch']);
    }

    public function test_each_filter_works_across_months(): void
    {
        $this->assertFinds(['category_id' => $this->food->id], ['NoteLunch', 'NoteSingara']); // includes the subcategory
        $this->assertFinds(['account_id' => $this->bank->id], ['NotePay']);
        $this->assertFinds(['type' => 'expense'], ['NoteLunch', 'NoteSingara', 'NoteUttara']);
        $this->assertFinds(['from' => '2026-11-10', 'to' => '2026-12-01'], ['NoteSingara', 'NoteUttara']);
        $this->assertFinds(['min' => 50, 'max' => 200], ['NoteLunch', 'NoteSingara']);
        $this->assertFinds(['q' => 'singara'], ['NoteSingara']);
        $this->assertFinds(['q' => 'salary'], ['NotePay']); // category name
        $this->assertFinds(['type' => 'expense', 'max' => 40], ['NoteUttara']);
    }

    public function test_results_can_be_sorted_and_totals_follow_the_filter(): void
    {
        $response = $this->actingAs($this->user)->get('/transactions?type=expense&sort=lowest');

        $this->assertSame(['NoteUttara', 'NoteSingara', 'NoteLunch'], $response->viewData('transactions')->pluck('note')->all());
        $this->assertEquals(280, $response->viewData('expense'));
        $this->assertEquals(0, $response->viewData('income'));
    }

    public function test_results_are_paginated_and_keep_the_filters(): void
    {
        foreach (range(1, 21) as $i) {
            $this->add($this->food, 10, '2026-12-03', 'Many'.$i);
        }

        $this->actingAs($this->user)->get('/transactions?q=Many')->assertOk()->assertSee('q=Many&amp;page=2', false);
        $this->assertCount(1, $this->get('/transactions?q=Many&page=2')->viewData('transactions'));
    }

    public function test_wrong_filters_are_explained_and_do_not_break_the_page(): void
    {
        $this->actingAs($this->user)->get('/transactions?from=2026-12-05&to=2026-12-01')->assertOk()->assertSee('The end date must be after the start date.');
        $this->get('/transactions?from=abc&min=x&max=5&sort=bad&type[]=1&q[]=1&month[]=2')->assertOk();
    }

    public function test_other_users_transactions_are_never_found(): void
    {
        $this->actingAs(User::factory()->create())->get('/transactions?q=Note')->assertOk()->assertDontSee('NotePay');
    }
}
