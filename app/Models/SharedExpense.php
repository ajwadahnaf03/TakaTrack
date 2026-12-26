<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * R13 (F13): something one member paid for the group. Its splits say who owes how much of it.
 */
class SharedExpense extends Model
{
    public const SPLIT_TYPES = ['equal' => 'Equally', 'exact' => 'Exact amounts', 'percent' => 'Percentages'];

    protected $fillable = ['paid_by_member_id', 'title', 'total_amount', 'date', 'split_type'];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'date' => 'date',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(ExpenseGroup::class, 'group_id');
    }

    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(GroupMember::class, 'paid_by_member_id');
    }

    public function splits(): HasMany
    {
        return $this->hasMany(ExpenseSplit::class, 'expense_id');
    }

    /**
     * Saves the shares worked out by SplitCalculator and replaces the old ones.
     *
     * @param  array<int, array{share_amount: float, percent: ?float}>  $shares  member id => share
     */
    public function split(array $shares): void
    {
        $this->splits()->delete();

        foreach ($shares as $memberId => $share) {
            $this->splits()->create(['member_id' => $memberId, ...$share]);
        }
    }

    /** Someone who left had a zero balance. Changing their old expenses would break that. */
    public function involvesFormerMember(): bool
    {
        return $this->paidBy->hasLeft()
            || $this->splits()->whereHas('member', fn ($q) => $q->whereNotNull('left_at'))->exists();
    }
}
