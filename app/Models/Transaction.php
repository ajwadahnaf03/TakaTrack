<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use HasFactory;

    public const TYPES = ['income', 'expense'];

    protected $fillable = ['account_id', 'category_id', 'type', 'amount', 'date', 'note'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeForMonth(Builder $query, string $month): Builder
    {
        [$y, $m] = explode('-', $month);

        return $query->whereYear('date', (int) $y)->whereMonth('date', (int) $m);
    }

    /**
     * R5 (F5): Transaction.search(filters) from the class diagram.
     * Every filter is optional: from, to, type, account_id, category_id, min, max, q.
     */
    public function scopeSearch(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->whereDate('date', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->whereDate('date', '<=', $to))
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['account_id'] ?? null, fn ($q, $id) => $q->where('account_id', $id))
            // Choosing "Food" also finds "Food › Snacks".
            ->when($filters['category_id'] ?? null, fn ($q, $id) => $q->whereHas('category',
                fn ($c) => $c->where('id', $id)->orWhere('parent_id', $id)))
            ->when(isset($filters['min']), fn ($q) => $q->where('amount', '>=', $filters['min']))
            ->when(isset($filters['max']), fn ($q) => $q->where('amount', '<=', $filters['max']))
            // The keyword is looked up in the note and in the category name.
            ->when($filters['q'] ?? null, function ($q, $keyword) {
                $like = '%'.addcslashes($keyword, '%_\\').'%';
                $q->where(fn ($w) => $w->where('note', 'like', $like)
                    ->orWhereHas('category', fn ($c) => $c->where('name', 'like', $like)));
            });
    }
}
