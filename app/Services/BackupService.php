<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Bill;
use App\Models\Category;
use App\Models\DebtLoan;
use App\Models\RecurringRule;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * R18 (F18): transactions as CSV, and a JSON backup that can be restored later.
 *
 * Ids in the file only link its rows to each other. Restoring gives every row a new id, so a
 * backup also works in another account. Shared groups belong to all their members and are left out.
 */
class BackupService
{
    public const VERSION = 1;

    /**
     * What is saved from each table, in the order it must be restored:
     * "links" point to a table that comes earlier, "columns" have their validation rules.
     * Categories are handled apart, because default categories belong to everyone.
     */
    private static function tables(): array
    {
        $money = ['required', 'numeric', 'min:0', 'max:9999999999'];
        $date = ['required', 'date_format:Y-m-d'];
        $dateOrNull = ['nullable', 'date_format:Y-m-d'];
        $timeOrNull = ['nullable', 'date_format:Y-m-d H:i:s'];
        $text = ['required', 'string', 'max:255'];
        $textOrNull = ['nullable', 'string', 'max:255'];
        $type = ['required', 'in:'.implode(',', Transaction::TYPES)];
        $month = ['required', 'date_format:Y-m'];
        $day = ['nullable', 'integer', 'between:1,31'];
        $yesNo = ['required', 'boolean'];
        $oneOf = fn (array $values) => ['required', 'in:'.implode(',', array_keys($values))];

        return [
            'accounts' => [
                'links' => [],
                'columns' => ['name' => $text, 'type' => $oneOf(Account::TYPES), 'opening_balance' => ['required', 'numeric', 'between:-9999999999,9999999999']],
            ],
            'recurring_rules' => [
                'links' => ['account_id' => 'accounts', 'category_id' => 'categories'],
                'columns' => ['type' => $type, 'amount' => $money, 'frequency' => $oneOf(RecurringRule::FREQUENCIES), 'next_run' => $date, 'repeat_day' => $day, 'end_date' => $dateOrNull, 'note' => $textOrNull],
            ],
            'transactions' => [
                'links' => ['account_id' => 'accounts', 'category_id' => 'categories', 'recurring_rule_id' => 'recurring_rules'],
                'columns' => ['type' => $type, 'amount' => $money, 'date' => $date, 'note' => $textOrNull],
            ],
            'transfers' => [
                'links' => ['from_account_id' => 'accounts', 'to_account_id' => 'accounts'],
                'columns' => ['amount' => $money, 'date' => $date, 'note' => $textOrNull],
            ],
            'budgets' => [
                'links' => ['category_id' => 'categories'],
                'columns' => ['month' => $month, 'limit_amount' => [...$money, 'gt:0']],
            ],
            'savings_goals' => [
                'links' => [],
                // created_at is the start of the goal's schedule (R19).
                'columns' => ['title' => $text, 'target_amount' => [...$money, 'gt:0'], 'target_date' => $dateOrNull, 'created_at' => $timeOrNull],
            ],
            'goal_contributions' => [
                'links' => ['goal_id' => 'savings_goals', 'account_id' => 'accounts'],
                'columns' => ['amount' => $money, 'date' => $date],
            ],
            'bills' => [
                'links' => ['category_id' => 'categories', 'transaction_id' => 'transactions'],
                'columns' => ['title' => $text, 'amount' => $money, 'due_date' => $date, 'repeat' => $oneOf(Bill::REPEATS), 'repeat_day' => $day, 'is_paid' => $yesNo, 'reminded_at' => $timeOrNull],
            ],
            'debt_loans' => [
                'links' => [],
                'columns' => ['person_name' => $text, 'direction' => $oneOf(DebtLoan::DIRECTIONS), 'principal' => [...$money, 'gt:0'], 'due_date' => $dateOrNull, 'status' => ['required', 'in:'.DebtLoan::OPEN.','.DebtLoan::CLOSED], 'note' => $textOrNull],
            ],
            'loan_repayments' => [
                'links' => ['loan_id' => 'debt_loans'],
                'columns' => ['amount' => $money, 'date' => $date],
            ],
        ];
    }

    /** Links that may be empty in the database. */
    private const OPTIONAL_LINKS = ['transactions.recurring_rule_id', 'bills.category_id', 'bills.transaction_id'];

    /** Tables without a user_id: they belong to the user through another table. */
    private const CHILD_TABLES = ['goal_contributions' => ['goal_id', 'savings_goals'], 'loan_repayments' => ['loan_id', 'debt_loans']];

    /**
     * Writes the transactions as CSV, oldest first. from and to are optional (Y-m-d).
     *
     * @param  resource  $output
     */
    public function exportCsv(User $user, $output, ?string $from = null, ?string $to = null): void
    {
        fwrite($output, "\u{FEFF}"); // tells Excel the file is UTF-8, so Bangla text is shown correctly
        $this->csvLine($output, ['Date', 'Type', 'Category', 'Subcategory', 'Account', 'Amount', 'Note']);

        $user->transactions()->with(['account', 'category.parent'])
            ->search(['from' => $from, 'to' => $to])
            ->orderBy('date')->orderBy('id')
            ->chunk(500, function (Collection $transactions) use ($output) {
                foreach ($transactions as $t) {
                    $this->csvLine($output, [
                        $t->date->toDateString(),
                        ucfirst($t->type),
                        ($t->category->parent ?? $t->category)->name,
                        $t->category->parent ? $t->category->name : '',
                        $t->account->name,
                        $t->amount,
                        $t->note,
                    ]);
                }
            });
    }

    public function createBackup(User $user): array
    {
        $categories = Category::visibleTo($user)->orderBy('id')->get()->map(fn (Category $c) => [
            'id' => $c->id, 'parent_id' => $c->parent_id, 'name' => $c->name, 'type' => $c->type, 'is_default' => $c->isDefault(),
        ]);

        $data = ['categories' => $categories->all()];
        foreach (self::tables() as $table => $spec) {
            $data[$table] = $this->ownRows($user, $table)->orderBy('id')->get()
                ->map(fn ($row) => $this->exportRow((array) $row, $spec))->all();
        }

        return ['app' => 'TakaTrack', 'version' => self::VERSION, 'created_at' => now()->toIso8601String(), 'data' => $data];
    }

    /**
     * Replaces the user's data with the backup. The whole file is checked first, and
     * everything happens in one database transaction: it works completely or changes nothing.
     *
     * @return array<string, int> how many rows of each table were restored
     *
     * @throws InvalidBackupException
     */
    public function restore(User $user, string $json): array
    {
        $data = $this->read($json);

        return DB::transaction(function () use ($user, $data) {
            User::whereKey($user->id)->lockForUpdate()->first(); // a double click waits here
            $user->deletePersonalData();

            $newIds = ['categories' => $this->restoreCategories($user, $data)];
            foreach (self::tables() as $table => $spec) {
                $newIds[$table] = $this->restoreTable($user, $table, $spec, $data[$table], $newIds, $data);
            }

            return array_map('count', array_intersect_key($data, self::tables()));
        });
    }

    /** Checks the file and returns its tables, with every row under its id. */
    private function read(string $json): array
    {
        $file = json_decode($json, true, 16);

        if (! is_array($file) || ($file['app'] ?? null) !== 'TakaTrack' || ! is_array($file['data'] ?? null)) {
            throw new InvalidBackupException('This is not a TakaTrack backup file.');
        }
        if (($file['version'] ?? null) !== self::VERSION) {
            throw new InvalidBackupException('This backup was made by another version of TakaTrack.');
        }

        $specs = ['categories' => [
            'links' => ['parent_id' => 'categories'],
            'columns' => ['name' => ['required', 'string', 'max:255'], 'type' => ['required', 'in:'.implode(',', Category::TYPES)], 'is_default' => ['required', 'boolean']],
        ]] + self::tables();
        $data = [];

        foreach ($specs as $table => $spec) {
            $rows = $file['data'][$table] ?? null;
            if (! is_array($rows)) {
                throw new InvalidBackupException("The backup file is damaged: {$table} is missing.");
            }

            $data[$table] = [];
            foreach (array_values($rows) as $i => $row) {
                $ok = is_array($row) && is_int($row['id'] ?? null) && ! isset($data[$table][$row['id']])
                    && Validator::make($row, $spec['columns'])->passes();
                if (! $ok) {
                    throw new InvalidBackupException("The backup file is damaged: {$table}, row ".($i + 1).'.');
                }
                $data[$table][$row['id']] = $row;
            }

            foreach ($data[$table] as $row) {
                $this->checkLinks($table, $spec['links'], $row, $data);
            }
        }

        return $data;
    }

    private function checkLinks(string $table, array $links, array $row, array $data): void
    {
        foreach ($links as $column => $target) {
            $id = $row[$column] ?? null;
            $ok = $id === null
                ? $table === 'categories' || in_array("{$table}.{$column}", self::OPTIONAL_LINKS, true)
                : is_int($id) && isset($data[$target][$id]);

            // Categories have two levels only, so a parent has no parent itself.
            if ($ok && $table === 'categories' && $id !== null) {
                $parent = $data['categories'][$id];
                $ok = ($parent['parent_id'] ?? null) === null && $parent['type'] === $row['type'];
            }
            if (! $ok) {
                throw new InvalidBackupException("The backup file is damaged: a link in {$table} points to nothing.");
            }
        }
    }

    /**
     * Own categories are created again. Default categories are looked up by name. If the admin has
     * removed one since the backup was made and it is still needed, the user gets their own copy.
     *
     * @return array<int, int> id in the file => id in the database
     */
    private function restoreCategories(User $user, array $data): array
    {
        $needed = [];
        foreach (self::tables() as $table => $spec) {
            if (isset($spec['links']['category_id'])) {
                $needed += array_flip(array_filter(array_column($data[$table], 'category_id')));
            }
        }

        $ids = [];
        $restore = function (int $id) use (&$restore, &$ids, $user, $data): int {
            if (isset($ids[$id])) {
                return $ids[$id];
            }
            $row = $data['categories'][$id];
            $parent = ($row['parent_id'] ?? null) === null ? null : $restore($row['parent_id']);
            $values = ['name' => $row['name'], 'type' => $row['type'], 'parent_id' => $parent];

            $default = $row['is_default'] ? Category::whereNull('user_id')->where($values)->value('id') : null;

            return $ids[$id] = $default ?? $user->categories()->create($values)->id;
        };

        foreach ($data['categories'] as $id => $row) {
            if (! $row['is_default'] || isset($needed[$id])) {
                $restore($id);
            }
        }

        return $ids;
    }

    /** @return array<int, int> id in the file => id in the database */
    private function restoreTable(User $user, string $table, array $spec, array $rows, array $newIds, array $data): array
    {
        // Only rows that other rows link to need their new id. The rest is saved in groups, which is much faster.
        $linked = [];
        foreach (self::tables() as $other => $otherSpec) {
            foreach (array_keys($otherSpec['links'], $table, true) as $column) {
                $linked += array_flip(array_filter(array_column($data[$other], $column)));
            }
        }

        $ids = [];
        $rest = [];
        foreach ($rows as $id => $row) {
            $values = ['created_at' => now(), 'updated_at' => now()];
            if (! isset(self::CHILD_TABLES[$table])) {
                $values['user_id'] = $user->id;
            }
            foreach (array_keys($spec['columns']) as $column) {
                $values[$column] = $row[$column] ?? $values[$column] ?? null;
            }
            foreach ($spec['links'] as $column => $target) {
                $values[$column] = isset($row[$column]) ? $newIds[$target][$row[$column]] : null;
            }

            if (isset($linked[$id])) {
                $ids[$id] = DB::table($table)->insertGetId($values);
            } else {
                $rest[] = $values;
            }
        }
        foreach (array_chunk($rest, 500) as $chunk) {
            DB::table($table)->insert($chunk);
        }

        return $ids;
    }

    private function ownRows(User $user, string $table): Builder
    {
        [$column, $parent] = self::CHILD_TABLES[$table] ?? [null, null];

        return DB::table($table)->when($parent,
            fn ($q) => $q->whereIn($column, DB::table($parent)->where('user_id', $user->id)->select('id')),
            fn ($q) => $q->where('user_id', $user->id));
    }

    /** Dates and amounts are written the same way, whatever database they come from. */
    private function exportRow(array $row, array $spec): array
    {
        $result = ['id' => $row['id']];
        foreach (array_keys($spec['links']) as $column) {
            $result[$column] = $row[$column];
        }
        foreach ($spec['columns'] as $column => $rules) {
            $value = $row[$column];
            $result[$column] = match (true) {
                $value === null => null,
                in_array('date_format:Y-m-d', $rules, true) => substr($value, 0, 10),
                in_array('numeric', $rules, true) => number_format((float) $value, 2, '.', ''),
                in_array('boolean', $rules, true) => (bool) $value,
                default => $value,
            };
        }

        return $result;
    }

    /** @param  resource  $output */
    private function csvLine($output, array $values): void
    {
        // Excel runs text that starts with = + - or @ as a formula. A quote in front keeps it as text.
        $safe = array_map(fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : $v, $values);

        fputcsv($output, $safe, ',', '"', '');
    }
}
