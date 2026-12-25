<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * R9 (F9): something the user saves for, with a target amount and an optional date.
 */
class SavingsGoal extends Model
{
    protected $fillable = ['title', 'target_amount', 'target_date'];

    protected function casts(): array
    {
        return [
            'target_amount' => 'decimal:2',
            'target_date' => 'date',
        ];
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(GoalContribution::class, 'goal_id');
    }

    /** Uses the sum loaded by SavingsGoalController@index when present. */
    public function savedAmount(): float
    {
        return round((float) ($this->contributions_sum_amount ?? $this->contributions()->sum('amount')), 2);
    }

    /** Percentage saved, never above 100. */
    public function progress(): float
    {
        return min(100, $this->savedAmount() / (float) $this->target_amount * 100);
    }

    public function remaining(): float
    {
        return max(0, round((float) $this->target_amount - $this->savedAmount(), 2));
    }

    public function isReached(): bool
    {
        return $this->remaining() <= 0;
    }

    /** How much to save each month to finish on time, or null when that cannot be said. */
    public function monthlyNeeded(): ?float
    {
        if ($this->isReached() || $this->target_date === null || $this->target_date->lt(today())) {
            return null;
        }

        $months = max(1, (int) ceil(round(today()->diffInMonths($this->target_date), 4)));

        return ceil($this->remaining() / $months * 100) / 100;
    }
}
