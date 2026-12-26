<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * R11 (F11): money the user lent to someone or borrowed from someone.
 * It is only a record of who owes what, so it does not change account balances.
 */
class DebtLoan extends Model
{
    public const DIRECTIONS = ['lent' => 'I lent money', 'borrowed' => 'I borrowed money'];

    public const OPEN = 'open';
    public const CLOSED = 'closed';

    protected $fillable = ['person_name', 'direction', 'principal', 'due_date', 'note'];

    protected $attributes = ['status' => self::OPEN];

    protected function casts(): array
    {
        return [
            'principal' => 'decimal:2',
            'due_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function repayments(): HasMany
    {
        return $this->hasMany(LoanRepayment::class, 'loan_id');
    }

    /** Uses the sum loaded by DebtLoanController@index when present. */
    public function repaid(): float
    {
        return round((float) ($this->repayments_sum_amount ?? $this->repayments()->sum('amount')), 2);
    }

    public function remaining(): float
    {
        return max(0, round((float) $this->principal - $this->repaid(), 2));
    }

    /** Percentage repaid, from 0 to 100. */
    public function progress(): float
    {
        return min(100, $this->repaid() / (float) $this->principal * 100);
    }

    /** Still open and the due date has passed. */
    public function isOverdue(): bool
    {
        return $this->status === self::OPEN && $this->due_date !== null && $this->due_date->lt(today());
    }

    /** Closes the loan when everything is repaid, and opens it again when that is no longer true. */
    public function refreshStatus(): void
    {
        $this->status = $this->remaining() <= 0 ? self::CLOSED : self::OPEN;
        $this->save();
    }
}
