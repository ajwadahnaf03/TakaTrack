<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A user inside an expense group (R12). */
class GroupMember extends Model
{
    protected $fillable = ['user_id', 'joined_at', 'left_at'];

    protected function casts(): array
    {
        return [
            'joined_at' => 'datetime',
            'left_at' => 'datetime',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(ExpenseGroup::class, 'group_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function paidExpenses(): HasMany
    {
        return $this->hasMany(SharedExpense::class, 'paid_by_member_id');
    }

    public function splits(): HasMany
    {
        return $this->hasMany(ExpenseSplit::class, 'member_id');
    }

    public function paymentsSent(): HasMany
    {
        return $this->hasMany(Settlement::class, 'from_member_id');
    }

    public function paymentsReceived(): HasMany
    {
        return $this->hasMany(Settlement::class, 'to_member_id');
    }

    /** Plus: this member gets money back. Minus: this member owes money. */
    public function netBalance(): float
    {
        return $this->group->balances()[$this->id] ?? 0.0;
    }

    public function hasHistory(): bool
    {
        return $this->paidExpenses()->exists() || $this->splits()->exists()
            || $this->paymentsSent()->exists() || $this->paymentsReceived()->exists();
    }

    public function hasLeft(): bool
    {
        return $this->left_at !== null;
    }

    /** "You" for the logged-in user, the name for everyone else. */
    public function displayName(): string
    {
        return $this->user_id === auth()->id() ? 'You' : $this->user->name;
    }
}
