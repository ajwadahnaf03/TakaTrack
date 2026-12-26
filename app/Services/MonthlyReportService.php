<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * R15 (F15): collects the numbers of one month. The web page and the PDF both use it,
 * so they always show the same figures.
 */
class MonthlyReportService
{
    public function __construct(private BudgetMonitorService $monitor) {}

    /** @param  string  $month  YYYY-MM */
    public function build(User $user, string $month): array
    {
        $transactions = $user->transactions()->with('category.parent')->forMonth($month)->get();
        $income = round((float) $transactions->where('type', 'income')->sum('amount'), 2);
        $expense = round((float) $transactions->where('type', 'expense')->sum('amount'), 2);

        return [
            'month' => Carbon::parse($month.'-01'),
            'count' => $transactions->count(),
            'income' => $income,
            'expense' => $expense,
            'net' => round($income - $expense, 2),
            // Part of the income that was not spent. Unknown when there is no income.
            'savedPercent' => $income > 0 ? round(($income - $expense) / $income * 100, 1) : null,
            'incomeByCategory' => $this->byCategory($transactions->where('type', 'income'), $income),
            'expenseByCategory' => $this->byCategory($transactions->where('type', 'expense'), $expense),
            'biggest' => $transactions->where('type', 'expense')->sortByDesc(fn (Transaction $t) => (float) $t->amount)->take(5)->values(),
            'budgets' => $this->monitor->status($user, $month),
        ];
    }

    /**
     * Totals per main category, biggest first. "Food › Snacks" is counted under "Food".
     *
     * @return Collection<int, array{name: string, amount: float, percent: float}>
     */
    private function byCategory(Collection $transactions, float $total): Collection
    {
        return $transactions
            ->groupBy(fn (Transaction $t) => $t->category->parent_id ?? $t->category_id)
            ->map(function (Collection $group) use ($total) {
                $category = $group->first()->category;
                $amount = round((float) $group->sum('amount'), 2);

                return [
                    'name' => ($category->parent ?? $category)->name,
                    'amount' => $amount,
                    'percent' => round($amount / $total * 100, 1),
                ];
            })
            ->sortByDesc('amount')
            ->values();
    }
}
