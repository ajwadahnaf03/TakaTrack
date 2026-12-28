<?php

namespace App\Services;

use App\Models\Category;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Adds up a user's money per category and per month.
 * R16 (F16) uses it for the charts, R17 (F17) to compare two periods and R19 (F19) for the tips.
 */
class SpendingAnalysisService
{
    /** Chart colours, checked to stay apart for colour-blind readers. Grey is for "Other". */
    public const COLORS = ['#257de0', '#f47230', '#00b894', '#f2a600', '#ee7fac'];
    public const OTHER_COLOR = '#9aa5b1';

    /**
     * R16: spending per category in the last $months months, up to and including $lastMonth.
     * With $only the spending inside that main category is shown per subcategory.
     *
     * @return array{months: Collection, rows: Collection, monthTotals: array<string, float>, total: float}
     */
    public function analyse(User $user, string $lastMonth, int $months, ?Category $only = null): array
    {
        $end = Carbon::parse($lastMonth.'-01')->endOfMonth();
        $start = $end->copy()->startOfMonth()->subMonths($months - 1);

        /** @var Collection<int, string> $keys "2026-10", "2026-11", ... */
        $keys = collect(range(0, $months - 1))->map(fn (int $i) => $start->copy()->addMonths($i)->format('Y-m'));
        $sums = $this->sums($user, $start, $end)->where('type', 'expense');

        if ($only) {
            $sums = $sums->filter(fn ($sum) => $sum['main']->id === $only->id);
        }

        $total = round($sums->sum('amount'), 2);

        $rows = $sums->groupBy(fn ($sum) => $only ? $sum['category']->id : $sum['main']->id)
            ->map(function (Collection $group) use ($keys, $only, $total) {
                $first = $group->first();
                $perMonth = $group->groupBy('month')->map(fn ($g) => $g->sum('amount'));
                $amount = round($group->sum('amount'), 2);

                return [
                    'id' => $only ? $first['category']->id : $first['main']->id,
                    'name' => match (true) {
                        $only === null => $first['main']->name,
                        $first['category']->id === $only->id => $only->name.' (no subcategory)',
                        default => $first['category']->name,
                    },
                    'amount' => $amount,
                    'percent' => round($amount / $total * 100, 1),
                    'months' => $keys->mapWithKeys(fn ($key) => [$key => round($perMonth[$key] ?? 0, 2)])->all(),
                ];
            })
            ->sortByDesc('amount')->values();

        return [
            'months' => $keys->map(fn ($key) => Carbon::parse($key.'-01')),
            'rows' => $rows,
            'monthTotals' => $keys->mapWithKeys(fn ($key) => [$key => round($rows->sum(fn ($row) => $row['months'][$key]), 2)])->all(),
            'total' => $total,
        ];
    }

    /**
     * R17: puts two periods side by side. The difference is always "second minus first".
     *
     * @param  array{0: CarbonInterface, 1: CarbonInterface}  $first  from and to
     * @param  array{0: CarbonInterface, 1: CarbonInterface}  $second  from and to
     */
    public function compare(User $user, array $first, array $second): array
    {
        $a = $this->sums($user, ...$first);
        $b = $this->sums($user, ...$second);

        $byCategory = fn (string $type) => $a->concat($b)->where('type', $type)
            ->unique(fn ($sum) => $sum['main']->id)
            ->map(fn ($sum) => ['name' => $sum['main']->name, ...$this->difference(
                $this->total($a, $type, $sum['main']->id), $this->total($b, $type, $sum['main']->id)
            )])
            ->sortBy([['b', 'desc'], ['a', 'desc'], ['name', 'asc']])->values();

        $income = $this->difference($this->total($a, 'income'), $this->total($b, 'income'));
        $expense = $this->difference($this->total($a, 'expense'), $this->total($b, 'expense'));
        $days = [$this->daysPassed(...$first), $this->daysPassed(...$second)];

        return [
            'income' => $income,
            'expense' => $expense,
            'net' => $this->difference(round($income['a'] - $expense['a'], 2), round($income['b'] - $expense['b'], 2)),
            // Fair when the periods are not equally long.
            'perDay' => $this->difference(round($expense['a'] / $days[0], 2), round($expense['b'] / $days[1], 2)),
            'expenseRows' => $byCategory('expense'),
            'incomeRows' => $byCategory('income'),
        ];
    }

    /** Spending per main category in one month, biggest first. */
    public function topCategories(User $user, string $month): Collection
    {
        return $this->analyse($user, $month, 1)['rows'];
    }

    /**
     * The database adds up per day and category. Months and main categories are joined in PHP,
     * because MySQL and SQLite (used by the tests) have different date functions.
     *
     * @return Collection<int, array{month: string, type: string, category: Category, main: Category, amount: float}>
     */
    private function sums(User $user, CarbonInterface $from, CarbonInterface $to): Collection
    {
        $rows = $user->transactions()
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->selectRaw('date, category_id, type, SUM(amount) as total')
            ->groupBy('date', 'category_id', 'type')
            ->toBase()->get();

        $categories = Category::with('parent')->findMany($rows->pluck('category_id')->unique())->keyBy('id');

        return $rows->map(fn ($row) => [
            'month' => substr($row->date, 0, 7),
            'type' => $row->type,
            'category' => $categories[$row->category_id],
            'main' => $categories[$row->category_id]->parent ?? $categories[$row->category_id],
            'amount' => (float) $row->total,
        ]);
    }

    private function total(Collection $sums, string $type, ?int $mainId = null): float
    {
        return round($sums->where('type', $type)
            ->when($mainId, fn ($s) => $s->filter(fn ($sum) => $sum['main']->id === $mainId))
            ->sum('amount'), 2);
    }

    /** percent is null when the first period is zero, because nothing can be divided by it. */
    private function difference(float $a, float $b): array
    {
        return [
            'a' => $a,
            'b' => $b,
            'diff' => round($b - $a, 2),
            'percent' => $a > 0 ? round(($b - $a) / $a * 100, 1) : null,
        ];
    }

    /** Days in the period. Days that are still in the future do not count. */
    private function daysPassed(CarbonInterface $from, CarbonInterface $to): int
    {
        $last = $to->isFuture() && $from->lte(today()) ? today() : $to;

        return max(1, (int) $from->copy()->startOfDay()->diffInDays($last->copy()->startOfDay()) + 1);
    }
}
