<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One member's share of a shared expense (R13). */
class ExpenseSplit extends Model
{
    protected $fillable = ['member_id', 'share_amount', 'percent'];

    protected function casts(): array
    {
        return [
            'share_amount' => 'decimal:2',
            'percent' => 'decimal:2',
        ];
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(SharedExpense::class, 'expense_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(GroupMember::class, 'member_id');
    }
}
