<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * R14 (F14): one member paid another member back.
 */
class Settlement extends Model
{
    protected $fillable = ['from_member_id', 'to_member_id', 'amount', 'date'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'date' => 'date',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(ExpenseGroup::class, 'group_id');
    }

    public function fromMember(): BelongsTo
    {
        return $this->belongsTo(GroupMember::class, 'from_member_id');
    }

    public function toMember(): BelongsTo
    {
        return $this->belongsTo(GroupMember::class, 'to_member_id');
    }

    public function involvesFormerMember(): bool
    {
        return $this->fromMember->hasLeft() || $this->toMember->hasLeft();
    }
}
