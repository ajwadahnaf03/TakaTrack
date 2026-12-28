<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * R19 (F19): one tip for one month. BudgetAdvisor creates and updates them.
 */
class Recommendation extends Model
{
    public const OVERSPENT = 'overspent_category';
    public const GOAL_BEHIND = 'goal_behind';
    public const HIGH_SHARE = 'high_share';

    public const TYPES = [
        self::OVERSPENT => 'Over budget',
        self::GOAL_BEHIND => 'Goal behind schedule',
        self::HIGH_SHARE => 'Large share of spending',
    ];

    protected $fillable = ['month', 'type', 'subject', 'message'];

    protected $attributes = ['is_read' => false];

    protected function casts(): array
    {
        return ['is_read' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function markRead(): void
    {
        $this->is_read = true;
        $this->save();
    }
}
