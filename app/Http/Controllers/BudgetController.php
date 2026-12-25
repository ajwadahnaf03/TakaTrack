<?php

namespace App\Http\Controllers;

use App\Http\Requests\BudgetRequest;
use App\Models\Budget;
use App\Models\Category;
use App\Services\BudgetMonitorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * R7 (F7): users set a spending limit per category for each month.
 * R8 (F8): status() shows the progress bars and warnings.
 */
class BudgetController extends Controller
{
    public function index(Request $request): View
    {
        $month = $this->month($request);

        return view('budgets.index', [
            'month' => $month,
            'budgets' => $request->user()->budgets()->with('category.parent')->where('month', $month)->get()
                ->sortBy(fn (Budget $b) => $b->category->fullName()),
            'lastMonthCount' => $request->user()->budgets()->where('month', $this->monthBefore($month))->count(),
        ]);
    }

    public function status(Request $request, BudgetMonitorService $monitor): View
    {
        $month = $this->month($request);

        return view('budgets.status', [
            'month' => $month,
            'items' => $monitor->status($request->user(), $month),
            'monitor' => $monitor,
        ]);
    }

    public function create(Request $request): View
    {
        return view('budgets.form', [
            'budget' => new Budget(['month' => $this->month($request)]),
            'categories' => Category::treeFor($request->user(), 'expense'),
        ]);
    }

    public function store(BudgetRequest $request): RedirectResponse
    {
        $budget = $request->user()->budgets()->create($request->validated());

        return redirect()->route('budgets.index', ['month' => $budget->month])->with('success', 'Budget added.');
    }

    public function edit(Request $request, Budget $budget): View
    {
        $this->authorize('update', $budget);

        return view('budgets.form', [
            'budget' => $budget,
            'categories' => Category::treeFor($request->user(), 'expense'),
        ]);
    }

    public function update(BudgetRequest $request, Budget $budget): RedirectResponse
    {
        $this->authorize('update', $budget);

        $budget->update($request->validated());

        return redirect()->route('budgets.index', ['month' => $budget->month])->with('success', 'Budget updated.');
    }

    public function destroy(Budget $budget): RedirectResponse
    {
        $this->authorize('delete', $budget);

        $budget->delete();

        return redirect()->route('budgets.index', ['month' => $budget->month])->with('success', 'Budget deleted.');
    }

    /** Copies last month's budgets. Categories that already have a budget this month are left alone. */
    public function copyLastMonth(Request $request): RedirectResponse
    {
        $month = $this->month($request);
        $copied = 0;

        foreach ($request->user()->budgets()->where('month', $this->monthBefore($month))->get() as $old) {
            $new = $request->user()->budgets()->firstOrCreate(
                ['category_id' => $old->category_id, 'month' => $month],
                ['limit_amount' => $old->limit_amount]
            );
            $copied += $new->wasRecentlyCreated ? 1 : 0;
        }

        return redirect()->route('budgets.index', ['month' => $month])
            ->with('success', $copied > 0 ? "$copied ".str('budget')->plural($copied).' copied from last month.' : 'There was nothing new to copy.');
    }

    /** The month from the request (YYYY-MM), or the current month when it is missing or wrong. */
    private function month(Request $request): string
    {
        $month = $request->input('month');

        return is_string($month) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) ? $month : now()->format('Y-m');
    }

    private function monthBefore(string $month): string
    {
        return Carbon::parse($month.'-01')->subMonth()->format('Y-m');
    }
}
