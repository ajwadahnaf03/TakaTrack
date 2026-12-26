<?php

namespace App\Models;

use App\Services\BalanceService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * R12 (F12): friends or roommates who share costs. The creator manages the members.
 */
class ExpenseGroup extends Model
{
    protected $fillable = ['name'];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Everyone who was ever in the group, also people who left. */
    public function members(): HasMany
    {
        return $this->hasMany(GroupMember::class, 'group_id');
    }

    public function activeMembers(): HasMany
    {
        return $this->members()->whereNull('left_at');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(SharedExpense::class, 'group_id');
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(Settlement::class, 'group_id');
    }

    /** Adds a user, or brings back someone who left earlier. */
    public function addMember(User $user): GroupMember
    {
        return $this->members()->updateOrCreate(['user_id' => $user->id], ['joined_at' => now(), 'left_at' => null]);
    }

    /**
     * Someone with shared expenses or payments is only marked as "left", because
     * deleting the row would also delete those records and change everyone's balance.
     */
    public function removeMember(GroupMember $member): void
    {
        $member->hasHistory() ? $member->update(['left_at' => now()]) : $member->delete();
    }

    public function memberFor(User $user): ?GroupMember
    {
        return $this->activeMembers()->where('user_id', $user->id)->first();
    }

    /** @return array<int, float> member id => balance (plus: gets money back, minus: owes money) */
    public function balances(): array
    {
        return app(BalanceService::class)->balances($this);
    }

    public function isSettled(): bool
    {
        return array_filter($this->balances(), fn (float $balance) => $balance != 0) === [];
    }
}
