<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    use HasFactory;

    public const TYPES = ['cash' => 'Cash', 'bank' => 'Bank', 'wallet' => 'Mobile wallet'];

    protected $fillable = ['name', 'type', 'opening_balance'];

    protected function casts(): array
    {
        return ['opening_balance' => 'decimal:2'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function transfersOut(): HasMany
    {
        return $this->hasMany(Transfer::class, 'from_account_id');
    }

    public function transfersIn(): HasMany
    {
        return $this->hasMany(Transfer::class, 'to_account_id');
    }

    public function goalContributions(): HasMany
    {
        return $this->hasMany(GoalContribution::class);
    }

    public function recurringRules(): HasMany
    {
        return $this->hasMany(RecurringRule::class);
    }

    /**
     * Running balance: opening balance + income - expenses + transfers in - transfers out
     * - money put into savings goals.
     * Uses pre-loaded sums (see AccountController@index) when present to avoid extra queries.
     */
    public function currentBalance(): float
    {
        $income = $this->income_sum ?? $this->transactions()->where('type', 'income')->sum('amount');
        $expense = $this->expense_sum ?? $this->transactions()->where('type', 'expense')->sum('amount');
        $in = $this->transfers_in_sum ?? $this->transfersIn()->sum('amount');
        $out = $this->transfers_out_sum ?? $this->transfersOut()->sum('amount');
        $saved = $this->goal_contributions_sum ?? $this->goalContributions()->sum('amount');

        return round((float) $this->opening_balance + $income - $expense + $in - $out - $saved, 2);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }
}
