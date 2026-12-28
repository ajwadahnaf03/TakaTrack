<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Category extends Model
{
    use HasFactory;

    public const TYPES = ['income', 'expense'];

    protected $fillable = ['name', 'type', 'parent_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function recurringRules(): HasMany
    {
        return $this->hasMany(RecurringRule::class);
    }

    public function budgets(): HasMany
    {
        return $this->hasMany(Budget::class);
    }

    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class);
    }

    /** Default categories (user_id NULL) plus the given user's own categories. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $user->id));
    }

    /**
     * Top-level categories with their subcategories, grouped by type ("income" / "expense").
     * Used to fill category dropdowns.
     */
    public static function treeFor(User $user, ?string $type = null): Collection
    {
        return static::visibleTo($user)
            ->whereNull('parent_id')
            ->when($type, fn ($q) => $q->where('type', $type))
            ->with(['children' => fn ($q) => $q->visibleTo($user)->orderBy('name')])
            ->orderBy('name')
            ->get()
            ->groupBy('type');
    }

    /** True when anything still points to this category. Its type cannot change then. */
    public function isInUse(): bool
    {
        return $this->transactions()->exists()
            || $this->children()->exists()
            || $this->recurringRules()->exists()
            || $this->budgets()->exists()
            || $this->bills()->exists();
    }

    public function isDefault(): bool
    {
        return $this->user_id === null;
    }

    /** "Food › Snacks" for subcategories, "Food" for top level. */
    public function fullName(): string
    {
        return $this->parent ? $this->parent->name.' › '.$this->name : $this->name;
    }
}
