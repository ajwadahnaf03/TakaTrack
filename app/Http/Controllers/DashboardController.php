<?php

namespace App\Http\Controllers;

use App\Services\BudgetAdvisor;
use App\Services\BudgetMonitorService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Home page after login: this month's totals, warnings, account balances and recent entries. */
class DashboardController extends Controller
{
    public function __invoke(Request $request, BudgetMonitorService $monitor, BudgetAdvisor $advisor): View
    {
        $user = $request->user();
        $month = now()->format('Y-m');
        $advisor->evaluate($user, $month); // R19: keeps the number next to "Tips" in the menu up to date

        $accounts = $user->accounts()
            ->withSum(['transactions as income_sum' => fn ($q) => $q->where('type', 'income')], 'amount')
            ->withSum(['transactions as expense_sum' => fn ($q) => $q->where('type', 'expense')], 'amount')
            ->withSum('transfersIn as transfers_in_sum', 'amount')
            ->withSum('transfersOut as transfers_out_sum', 'amount')
            ->withSum('goalContributions as goal_contributions_sum', 'amount')
            ->orderBy('name')
            ->get();

        $income = $user->transactions()->forMonth($month)->where('type', 'income')->sum('amount');
        $expense = $user->transactions()->forMonth($month)->where('type', 'expense')->sum('amount');

        return view('dashboard', [
            'accounts' => $accounts,
            'balance' => $accounts->sum(fn ($a) => $a->currentBalance()),
            'budgetAlerts' => $monitor->alerts($user, $month)->map(fn ($item) => $monitor->message($item)),
            'dueBills' => $user->bills()->needsReminder()->orderBy('due_date')->get(),
            'income' => $income,
            'expense' => $expense,
            'recent' => $user->transactions()->with(['account', 'category.parent'])->latest('date')->latest('id')->limit(8)->get(),
        ]);
    }
}
