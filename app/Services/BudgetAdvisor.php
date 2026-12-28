<?php

namespace App\Services;

use App\Models\Recommendation;
use App\Models\SavingsGoal;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * R19 (F19): three fixed rules that suggest where to cut back. No AI is used.
 *
 * 1. Overspent category: more was spent than the budget of the month allows.
 * 2. Goal behind schedule: less was saved than an even pace towards the target date needs.
 * 3. High spending share: one category takes a large part of all spending.
 */
class BudgetAdvisor
{
    /** Rule 2 allows this much delay (percent of the target) before it speaks up. */
    public const GOAL_TOLERANCE_PERCENT = 5;

    /** Rule 3 starts at this share of the month's spending ... */
    public const HIGH_SHARE_PERCENT = 40;

    /** ... and waits for this many expenses, because early in a month every share is large. */
    public const HIGH_SHARE_MIN_EXPENSES = 5;

    public function __construct(
        private BudgetMonitorService $monitor,
        private SpendingAnalysisService $analysis,
    ) {}

    /**
     * Checks the rules and saves the result. A tip that is still true keeps its "read" mark and
     * gets the newest numbers. A tip that is no longer true is removed.
     *
     * @param  string  $month  YYYY-MM
     * @return Collection<int, Recommendation>
     */
    public function evaluate(User $user, string $month): Collection
    {
        $top = $this->analysis->topCategories($user, $month);
        $overspent = $this->overspentCategories($user, $month);
        $tips = $overspent->concat($this->highShare($user, $month, $top, $overspent->pluck('main_id')));
        $types = [Recommendation::OVERSPENT, Recommendation::HIGH_SHARE];

        // Goals are judged by today's date, so older months keep the goal tips they had.
        if ($month === now()->format('Y-m')) {
            $tips = $tips->concat($this->goalsBehind($user, $top));
            $types[] = Recommendation::GOAL_BEHIND;
        }

        $saved = $tips->map(fn (array $tip) => $user->recommendations()->updateOrCreate(
            ['month' => $month, 'type' => $tip['type'], 'subject' => $tip['subject']],
            ['message' => $tip['message']]
        ));

        $user->recommendations()->where('month', $month)->whereIn('type', $types)
            ->whereNotIn('id', $saved->pluck('id'))->delete();

        return $user->recommendations()->where('month', $month)->orderBy('is_read')->orderBy('id')->get();
    }

    /** Rule 1 */
    private function overspentCategories(User $user, string $month): Collection
    {
        return $this->monitor->alerts($user, $month)
            ->filter(fn (array $item) => $item['spent'] > (float) $item['budget']->limit_amount)
            ->map(function (array $item) use ($user, $month) {
                $category = $item['budget']->category;
                $message = $this->monitor->message($item);

                // For a main category, say which subcategory costs the most.
                $biggest = $category->parent_id === null
                    ? $this->analysis->analyse($user, $month, 1, $category)['rows']->first(fn ($row) => $row['id'] !== $category->id)
                    : null;
                $message .= $biggest
                    ? " Start with {$biggest['name']}, where you spent {$this->taka($biggest['amount'])}."
                    : ($month === now()->format('Y-m') ? ' Try to hold back here until the month ends.' : ' Spend less on it next time, or set a limit that fits better.');

                return [
                    'type' => Recommendation::OVERSPENT,
                    'subject' => 'category:'.$category->id,
                    'main_id' => $category->parent_id ?? $category->id,
                    'message' => $message,
                ];
            })->values();
    }

    /** Rule 2 */
    private function goalsBehind(User $user, Collection $top): Collection
    {
        $cut = $top->isEmpty() ? '' : " Your biggest spending this month is {$top[0]['name']} ({$this->taka($top[0]['amount'])}), so look there first.";

        return $user->savingsGoals()->whereNotNull('target_date')->withSum('contributions', 'amount')->get()
            ->filter(fn (SavingsGoal $goal) => ! $goal->isReached()
                && $goal->expectedByNow() - $goal->savedAmount() >= $goal->target_amount * self::GOAL_TOLERANCE_PERCENT / 100)
            ->map(function (SavingsGoal $goal) use ($cut) {
                $date = $goal->target_date->format('j M Y');

                return [
                    'type' => Recommendation::GOAL_BEHIND,
                    'subject' => 'goal:'.$goal->id,
                    'message' => ($goal->target_date->lt(today())
                        ? "{$goal->title}: the target date ({$date}) has passed and {$this->taka($goal->remaining())} is still missing. Choose a new date or add the rest."
                        : "{$goal->title}: you saved {$this->taka($goal->savedAmount())}, but an even pace would be {$this->taka($goal->expectedByNow())} by now. Save {$this->taka($goal->monthlyNeeded())} a month to finish by {$date}."
                    ).$cut,
                ];
            })->values();
    }

    /** Rule 3. Categories that already have an "over budget" tip are skipped. */
    private function highShare(User $user, string $month, Collection $top, Collection $skip): Collection
    {
        if ($user->transactions()->where('type', 'expense')->forMonth($month)->count() < self::HIGH_SHARE_MIN_EXPENSES) {
            return collect();
        }

        return $top
            ->filter(fn (array $row) => $top->count() > 1 && $row['percent'] >= self::HIGH_SHARE_PERCENT && ! $skip->contains($row['id']))
            ->map(fn (array $row) => [
                'type' => Recommendation::HIGH_SHARE,
                'subject' => 'category:'.$row['id'],
                'message' => "{$row['name']} takes {$row['percent']}% of your spending ({$this->taka($row['amount'])}). "
                    ."Spending 10% less there would save {$this->taka($row['amount'] / 10)}.",
            ])->values();
    }

    private function taka(float $amount): string
    {
        return '৳'.number_format($amount, 2);
    }
}
