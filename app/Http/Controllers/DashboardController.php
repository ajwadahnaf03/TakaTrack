<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\BudgetAdvisor;
use App\Services\BudgetMonitorService;
use App\Services\SpendingAnalysisService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Home page after login: this month's totals, warnings, account balances and recent entries. */
class DashboardController extends Controller
{
    public function __invoke(Request $request, BudgetMonitorService $monitor, BudgetAdvisor $advisor, SpendingAnalysisService $analysis): View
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
            'trendChart' => $this->trendChart($user),
            'topCategories' => $analysis->topCategories($user, $month)->take(5),
            'recent' => $user->transactions()->with(['account', 'category.parent'])->latest('date')->latest('id')->limit(8)->get(),
        ]);
    }

    /** Income and spending of the last 6 months, for Chart.js. */
    private function trendChart(User $user): array
    {
        $months = collect(range(5, 0))->map(fn (int $back) => now()->startOfMonth()->subMonths($back));

        $perDay = $user->transactions()
            ->whereDate('date', '>=', $months->first()->toDateString())
            ->whereDate('date', '<=', now()->endOfMonth()->toDateString())
            ->selectRaw('date, type, SUM(amount) as total')->groupBy('date', 'type')->toBase()->get();

        $values = fn (string $type) => $months->map(fn ($month) => round($perDay
            ->filter(fn ($row) => $row->type === $type && str_starts_with($row->date, $month->format('Y-m')))
            ->sum('total'), 2));

        return [
            'labels' => $months->map(fn ($month) => $month->format('M')),
            'series' => [
                ['name' => 'Income', 'values' => $values('income'), 'color' => '#0f8a76'],
                ['name' => 'Spending', 'values' => $values('expense'), 'color' => '#f47230'],
            ],
            'money' => true,
        ];
    }
}
