<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * R8 (F8): compares each budget with what was really spent and says which ones need a warning.
 */
class BudgetMonitorService
{
    /**
     * All budgets of a month with their progress, the most used one first.
     *
     * @return Collection<int, array{budget: Budget, spent: float, percent: float, level: string}>
     */
    public function status(User $user, string $month): Collection
    {
        return $user->budgets()->with('category.parent')->where('month', $month)->get()
            ->map(fn (Budget $budget) => $this->describe($budget))
            ->sortByDesc('percent')
            ->values();
    }

    /** Only the budgets at 80% or more. */
    public function alerts(User $user, string $month): Collection
    {
        return $this->status($user, $month)->where('level', '!=', Budget::OK)->values();
    }

    /**
     * The warning to show right after an expense is saved, or null when the budgets are fine.
     * An expense in "Food › Snacks" counts for the Snacks budget and for the Food budget.
     */
    public function warningFor(Transaction $transaction): ?string
    {
        if ($transaction->type !== 'expense') {
            return null;
        }

        $category = Category::find($transaction->category_id);

        $messages = $this->alerts($transaction->user, $transaction->date->format('Y-m'))
            ->filter(fn ($item) => in_array($item['budget']->category_id, [$category->id, $category->parent_id], true))
            ->map(fn ($item) => $this->message($item));

        return $messages->isEmpty() ? null : $messages->implode(' ');
    }

    /** One sentence for an alert, for example "Food: 85% of the ৳5,000.00 budget is used." */
    public function message(array $item): string
    {
        $name = $item['budget']->category->fullName();
        $limit = '৳'.number_format($item['budget']->limit_amount, 2);
        $over = $item['spent'] - $item['budget']->limit_amount;

        return match (true) {
            $over > 0 => "{$name}: over the {$limit} budget by ৳".number_format($over, 2).'.',
            $item['level'] === Budget::REACHED => "{$name}: the {$limit} budget is fully used.",
            default => "{$name}: ".floor($item['percent'])."% of the {$limit} budget is used.",
        };
    }

    private function describe(Budget $budget): array
    {
        $spent = $budget->spent();

        return [
            'budget' => $budget,
            'spent' => $spent,
            'percent' => $budget->percentUsed($spent),
            'level' => $budget->checkLimit($spent),
        ];
    }
}
