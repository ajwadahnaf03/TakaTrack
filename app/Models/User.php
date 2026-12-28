<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_USER = 'user';
    public const ROLE_ADMIN = 'admin';

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_blocked' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }

    /** Only the user's own categories (not the default ones). */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(Transfer::class);
    }

    public function recurringRules(): HasMany
    {
        return $this->hasMany(RecurringRule::class);
    }

    public function budgets(): HasMany
    {
        return $this->hasMany(Budget::class);
    }

    public function savingsGoals(): HasMany
    {
        return $this->hasMany(SavingsGoal::class);
    }

    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(DebtLoan::class);
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class);
    }

    /** This user's places in shared groups, also in groups they left. */
    public function memberships(): HasMany
    {
        return $this->hasMany(GroupMember::class);
    }

    /** Leaves out people whose account was deleted (see UserRemovalService). */
    public function scopeExisting(Builder $query): Builder
    {
        return $query->whereNull('deleted_at');
    }

    /**
     * Deletes everything only this user can see. Shared groups stay.
     * The order matters: a category cannot be deleted while a transaction still uses it.
     */
    public function deletePersonalData(): void
    {
        $this->recommendations()->delete();
        $this->bills()->delete();
        $this->transactions()->delete();
        $this->recurringRules()->delete();
        $this->transfers()->delete();
        $this->budgets()->delete();
        $this->savingsGoals()->delete(); // with their contributions
        $this->loans()->delete();        // with their repayments
        $this->accounts()->delete();
        $this->categories()->whereNotNull('parent_id')->delete();
        $this->categories()->delete();
    }

    /** Groups the user is in now (not the ones they left). */
    public function expenseGroups(): BelongsToMany
    {
        return $this->belongsToMany(ExpenseGroup::class, 'group_members', 'user_id', 'group_id')->wherePivotNull('left_at');
    }
}
