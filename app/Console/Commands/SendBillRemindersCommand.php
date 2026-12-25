<?php

namespace App\Console\Commands;

use App\Models\Bill;
use Illuminate\Console\Command;
use Throwable;

/** R10: run every day by the scheduler (see routes/console.php). */
class SendBillRemindersCommand extends Command
{
    protected $signature = 'bills:send-reminders';

    protected $description = 'Email users about unpaid bills that are due soon';

    public function handle(): int
    {
        $sent = 0;
        $failed = 0;

        $bills = Bill::needsReminder()
            ->whereNull('reminded_at')
            ->whereRelation('user', 'is_blocked', false)
            ->with('user')
            ->get();

        foreach ($bills as $bill) {
            try {
                $bill->sendReminder();
                $sent++;
            } catch (Throwable $e) {
                // One bad address must not stop the others. It is tried again on the next run.
                report($e);
                $failed++;
            }
        }

        $this->info("Sent {$sent} bill reminder(s), {$failed} failed.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
