<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * R7 (F7): the spending limit of one expense category in one month (YYYY-MM).
 */
class Budget extends Model
{
    /** Percentage where the first warning appears (R8). */
    public const WARNING_PERCENT = 80;

    public const OK = 'ok';
    public const NEAR = 'near';       // 80% or more
    public const REACHED = 'reached'; // 100% or more

    protected $fillable = ['category_id', 'month', 'limit_amount'];

    protected function casts(): array
    {
        return ['limit_amount' => 'decimal:2'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** Expenses of the month in this category and its subcategories. */
    public function spent(): float
    {
        return (float) Transaction::where('user_id', $this->user_id)
            ->where('type', 'expense')
            ->forMonth($this->month)
            ->whereHas('category', fn ($q) => $q->where('id', $this->category_id)->orWhere('parent_id', $this->category_id))
            ->sum('amount');
    }

    /** Pass $spent when it is already known, to avoid a second query. */
    public function percentUsed(?float $spent = null): float
    {
        return ($spent ?? $this->spent()) / (float) $this->limit_amount * 100;
    }

    /** "ok", "near" (80%) or "reached" (100%). */
    public function checkLimit(?float $spent = null): string
    {
        $percent = round($this->percentUsed($spent), 4);

        return match (true) {
            $percent >= 100 => self::REACHED,
            $percent >= self::WARNING_PERCENT => self::NEAR,
            default => self::OK,
        };
    }
}
