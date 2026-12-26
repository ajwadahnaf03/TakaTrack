<?php

namespace App\Http\Controllers;

use App\Http\Requests\SharedExpenseRequest;
use App\Models\ExpenseGroup;
use App\Models\SharedExpense;
use App\Services\SplitCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * R13 (F13): members add a group expense and split it equally, by exact amounts or by percentages.
 */
class SharedExpenseController extends Controller
{
    private const LOCKED = 'This expense includes someone who left the group, so it can no longer be changed.';

    public function create(Request $request, ExpenseGroup $group): View
    {
        $this->authorize('view', $group);

        return $this->form($group, new SharedExpense([
            'date' => today(),
            'split_type' => 'equal',
            'paid_by_member_id' => $group->memberFor($request->user())->id,
        ]));
    }

    public function store(SharedExpenseRequest $request, ExpenseGroup $group, SplitCalculator $calculator): RedirectResponse
    {
        $this->authorize('view', $group);

        DB::transaction(fn () => $group->expenses()->create($request->expenseData())->split($request->shares($calculator)));

        return redirect()->route('groups.show', $group)->with('success', 'Expense added and split.');
    }

    public function edit(ExpenseGroup $group, SharedExpense $expense): View|RedirectResponse
    {
        $this->authorize('view', $group);

        if ($expense->involvesFormerMember()) {
            return redirect()->route('groups.show', $group)->withErrors(['group' => self::LOCKED]);
        }

        return $this->form($group, $expense);
    }

    public function update(SharedExpenseRequest $request, ExpenseGroup $group, SharedExpense $expense, SplitCalculator $calculator): RedirectResponse
    {
        $this->authorize('view', $group);

        if ($expense->involvesFormerMember()) {
            return redirect()->route('groups.show', $group)->withErrors(['group' => self::LOCKED]);
        }

        DB::transaction(function () use ($request, $expense, $calculator) {
            $expense->update($request->expenseData());
            $expense->split($request->shares($calculator));
        });

        return redirect()->route('groups.show', $group)->with('success', 'Expense updated.');
    }

    public function destroy(ExpenseGroup $group, SharedExpense $expense): RedirectResponse
    {
        $this->authorize('view', $group);

        if ($expense->involvesFormerMember()) {
            return redirect()->route('groups.show', $group)->withErrors(['group' => self::LOCKED]);
        }

        $expense->delete();

        return redirect()->route('groups.show', $group)->with('success', 'Expense deleted.');
    }

    private function form(ExpenseGroup $group, SharedExpense $expense): View
    {
        return view('groups.expenses.form', [
            'group' => $group,
            'expense' => $expense,
            'members' => $group->activeMembers()->with('user')->orderBy('id')->get(),
            'splits' => $expense->splits()->get()->keyBy('member_id'),
        ]);
    }
}
