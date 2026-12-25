<?php

namespace App\Models;

use App\Notifications\BillDueNotification;
use App\Services\RepeatSchedule;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * R10 (F10): a bill with a due date. Paying a repeating bill creates the next one.
 */
class Bill extends Model
{
    public const REPEATS = ['none' => 'Does not repeat', 'weekly' => 'Every week', 'monthly' => 'Every month', 'yearly' => 'Every year'];

    /** Reminders start this many days before the due date. */
    public const REMIND_DAYS = 3;

    protected $fillable = ['category_id', 'title', 'amount', 'due_date', 'repeat', 'repeat_day'];

    protected $attributes = ['is_paid' => false, 'repeat' => 'none'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'due_date' => 'date',
            'is_paid' => 'boolean',
            'reminded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** The expense that paid this bill, if one was recorded. */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    /** Unpaid bills that are overdue or due within REMIND_DAYS. */
    public function scopeNeedsReminder(Builder $query): Builder
    {
        return $query->where('is_paid', false)
            ->whereDate('due_date', '<=', today()->addDays(self::REMIND_DAYS)->toDateString());
    }

    public function isOverdue(): bool
    {
        return ! $this->is_paid && $this->due_date->lt(today());
    }

    /** "Overdue by 2 days", "Due today", "Due in 3 days". */
    public function dueLabel(): string
    {
        $days = (int) today()->diffInDays($this->due_date);

        return match (true) {
            $days < 0 => 'Overdue by '.abs($days).' '.str('day')->plural(abs($days)),
            $days === 0 => 'Due today',
            $days === 1 => 'Due tomorrow',
            default => 'Due in '.$days.' days',
        };
    }

    /**
     * Marks the bill as paid. With an account it also records the expense, so the balance and
     * the budget are updated. Returns the next bill when this one repeats.
     */
    public function markPaid(?Account $account, CarbonInterface $date): ?Bill
    {
        return DB::transaction(function () use ($account, $date) {
            // A double click must not pay the same bill twice.
            if (static::whereKey($this->id)->lockForUpdate()->value('is_paid')) {
                return null;
            }

            if ($account) {
                $transaction = $this->user->transactions()->create([
                    'account_id' => $account->id,
                    'category_id' => $this->category_id,
                    'type' => 'expense',
                    'amount' => $this->amount,
                    'date' => $date,
                    'note' => 'Bill: '.$this->title,
                ]);
                $this->transaction_id = $transaction->id;
            }

            $this->is_paid = true;
            $this->save();

            return $this->repeat === 'none' ? null : $this->user->bills()->create([
                'category_id' => $this->category_id,
                'title' => $this->title,
                'amount' => $this->amount,
                'due_date' => RepeatSchedule::next($this->due_date, $this->repeat, $this->repeat_day),
                'repeat' => $this->repeat,
                'repeat_day' => $this->repeat_day,
            ]);
        });
    }

    /** Emails the owner once. reminded_at stops a second email for the same bill. */
    public function sendReminder(): void
    {
        $this->user->notify(new BillDueNotification($this));

        $this->reminded_at = now();
        $this->save();
    }
}
