<?php

namespace App\Models;

use App\Services\RepeatSchedule;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * R6 (F6): a rule such as "rent, ৳4,000, every month" that creates transactions by itself.
 */
class RecurringRule extends Model
{
    public const FREQUENCIES = ['daily' => 'Every day', 'weekly' => 'Every week', 'monthly' => 'Every month', 'yearly' => 'Every year'];

    protected $fillable = ['account_id', 'category_id', 'type', 'amount', 'frequency', 'next_run', 'repeat_day', 'end_date', 'note'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'next_run' => 'date',
            'end_date' => 'date',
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

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /** True when the end date has passed and nothing more will be created. */
    public function isFinished(): bool
    {
        return $this->end_date !== null && $this->next_run->gt($this->end_date);
    }

    /**
     * Creates every transaction that is due up to today and moves next_run forward.
     * If the scheduler was off for a while, the missed entries are created with their own dates.
     *
     * @return int how many transactions were created
     */
    public function generateDue(?CarbonInterface $today = null): int
    {
        $today ??= today();

        return DB::transaction(function () use ($today) {
            // Lock the row and read it again, so two runs at once cannot create the same entry twice.
            $rule = static::whereKey($this->id)->lockForUpdate()->first();
            $created = 0;

            while ($rule && $rule->next_run->lte($today) && ! $rule->isFinished()) {
                $transaction = $rule->transactions()->make([
                    'account_id' => $rule->account_id,
                    'category_id' => $rule->category_id,
                    'type' => $rule->type,
                    'amount' => $rule->amount,
                    'date' => $rule->next_run,
                    'note' => $rule->note,
                ]);
                $transaction->user_id = $rule->user_id;
                $transaction->save();

                $rule->next_run = RepeatSchedule::next($rule->next_run, $rule->frequency, $rule->repeat_day);
                $created++;
            }

            if ($created > 0) {
                $rule->save();
                $this->refresh();
            }

            return $created;
        });
    }
}
