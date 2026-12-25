<?php

namespace App\Http\Controllers;

use App\Http\Requests\GoalContributionRequest;
use App\Http\Requests\SavingsGoalRequest;
use App\Models\GoalContribution;
use App\Models\SavingsGoal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * R9 (F9): users create savings goals and add money to them from an account.
 */
class SavingsGoalController extends Controller
{
    public function index(Request $request): View
    {
        $goals = $request->user()->savingsGoals()->withSum('contributions', 'amount')->orderBy('title')->get();

        return view('goals.index', [
            'goals' => $goals,
            'totalSaved' => $goals->sum(fn (SavingsGoal $goal) => $goal->savedAmount()),
        ]);
    }

    public function create(): View
    {
        return view('goals.form', ['goal' => new SavingsGoal]);
    }

    public function store(SavingsGoalRequest $request): RedirectResponse
    {
        $goal = $request->user()->savingsGoals()->create($request->validated());

        return redirect()->route('goals.show', $goal)->with('success', 'Goal created. Add your first contribution below.');
    }

    public function show(Request $request, SavingsGoal $goal): View
    {
        $this->authorize('view', $goal);

        return view('goals.show', [
            'goal' => $goal,
            'contributions' => $goal->contributions()->with('account')->latest('date')->latest('id')->get(),
            'accounts' => $request->user()->accounts()->orderBy('name')->get(),
        ]);
    }

    public function edit(SavingsGoal $goal): View
    {
        $this->authorize('update', $goal);

        return view('goals.form', ['goal' => $goal]);
    }

    public function update(SavingsGoalRequest $request, SavingsGoal $goal): RedirectResponse
    {
        $this->authorize('update', $goal);

        $goal->update($request->validated());

        return redirect()->route('goals.show', $goal)->with('success', 'Goal updated.');
    }

    /** Contributions are deleted with the goal, so the money returns to the accounts. */
    public function destroy(SavingsGoal $goal): RedirectResponse
    {
        $this->authorize('delete', $goal);

        $goal->delete();

        return redirect()->route('goals.index')->with('success', 'Goal deleted. Its savings are back in your accounts.');
    }

    public function storeContribution(GoalContributionRequest $request, SavingsGoal $goal): RedirectResponse
    {
        $this->authorize('update', $goal);

        $goal->contributions()->create($request->validated());

        return redirect()->route('goals.show', $goal)
            ->with('success', $goal->isReached() ? 'Contribution added. You reached this goal!' : 'Contribution added.');
    }

    public function destroyContribution(SavingsGoal $goal, GoalContribution $contribution): RedirectResponse
    {
        $this->authorize('update', $goal);

        $contribution->delete();

        return redirect()->route('goals.show', $goal)->with('success', 'Contribution removed. The money is back in the account.');
    }
}
