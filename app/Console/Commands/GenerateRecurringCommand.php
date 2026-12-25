<?php

namespace App\Console\Commands;

use App\Models\RecurringRule;
use Illuminate\Console\Command;

/** R6: run every day by the scheduler (see routes/console.php). */
class GenerateRecurringCommand extends Command
{
    protected $signature = 'recurring:generate';

    protected $description = 'Create the transactions of all recurring rules that are due';

    public function handle(): int
    {
        $created = 0;

        RecurringRule::whereDate('next_run', '<=', today()->toDateString())
            ->eachById(function (RecurringRule $rule) use (&$created) {
                $created += $rule->generateDue();
            });

        $this->info("Created {$created} recurring transaction(s).");

        return self::SUCCESS;
    }
}
