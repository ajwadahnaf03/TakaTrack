<?php

namespace App\Services;

/**
 * R13 (F13): divides a shared expense between members.
 *
 * It counts in paisa (whole numbers), so the shares always add up to the exact total.
 * Example: ৳100 for 3 people is 33.34 + 33.33 + 33.33.
 */
class SplitCalculator
{
    /**
     * @param  int[]  $memberIds
     * @return array<int, array{share_amount: float, percent: ?float}> member id => share
     */
    public function equal(float $total, array $memberIds): array
    {
        return $this->byWeight($total, array_fill_keys($memberIds, 1));
    }

    /** @param  array<int, float>  $amounts  member id => amount. The request checks that they add up to the total. */
    public function exact(array $amounts): array
    {
        return array_map(fn ($amount) => ['share_amount' => round((float) $amount, 2), 'percent' => null], $amounts);
    }

    /** @param  array<int, float>  $percents  member id => percentage. The request checks that they add up to 100. */
    public function percent(float $total, array $percents): array
    {
        $shares = $this->byWeight($total, array_map(fn ($percent) => self::toPaisa($percent), $percents));

        foreach ($percents as $memberId => $percent) {
            $shares[$memberId]['percent'] = (float) $percent;
        }

        return $shares;
    }

    /** 12.34 => 1234. Works for taka and for percentages, because both have two decimals. */
    public static function toPaisa(float|string $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    /**
     * Everyone first gets their share rounded down. The few paisa left over go one by one
     * to the members who lost the most in the rounding.
     *
     * @param  array<int, int>  $weights  member id => weight
     */
    private function byWeight(float $total, array $weights): array
    {
        $totalPaisa = self::toPaisa($total);
        $sum = array_sum($weights);
        $shares = $lost = [];

        foreach ($weights as $memberId => $weight) {
            $shares[$memberId] = intdiv($totalPaisa * $weight, $sum);
            $lost[$memberId] = ($totalPaisa * $weight) % $sum;
        }

        arsort($lost);
        $left = $totalPaisa - array_sum($shares);
        foreach (array_slice(array_keys($lost), 0, $left) as $memberId) {
            $shares[$memberId]++;
        }

        return array_map(fn (int $paisa) => ['share_amount' => (float) ($paisa / 100), 'percent' => null], $shares);
    }
}
