<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ExpenseGroup;
use App\Models\Transaction;
use App\Models\User;
use App\Services\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** R18: CSV export, backup and restore. */
class BackupTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Category $food;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-15 12:00:00');
        $this->food = Category::create(['name' => 'Food', 'type' => 'expense']);
        $this->user = $this->fill(User::factory()->create());
    }

    /** One row (or more) in every table the backup covers. */
    private function fill(User $user): User
    {
        $cash = $user->accounts()->create(['name' => 'Cash', 'type' => 'cash', 'opening_balance' => 1000]);
        $bank = $user->accounts()->create(['name' => 'Bank', 'type' => 'bank', 'opening_balance' => -50.5]);
        $fuchka = $user->categories()->create(['name' => 'ফুচকা', 'type' => 'expense', 'parent_id' => $this->food->id]);
        $rule = $user->recurringRules()->create(['account_id' => $cash->id, 'category_id' => $this->food->id, 'type' => 'expense', 'amount' => 30, 'frequency' => 'monthly', 'next_run' => '2026-12-31', 'repeat_day' => 31]);
        $auto = $rule->transactions()->make(['account_id' => $cash->id, 'category_id' => $this->food->id, 'type' => 'expense', 'amount' => 30, 'date' => '2026-11-30']);
        $auto->user_id = $user->id;
        $auto->save();
        $user->transactions()->create(['account_id' => $cash->id, 'category_id' => $fuchka->id, 'type' => 'expense', 'amount' => 45.25, 'date' => '2026-12-01', 'note' => '=1+1']);
        $user->transfers()->create(['from_account_id' => $cash->id, 'to_account_id' => $bank->id, 'amount' => 100, 'date' => '2026-12-02']);
        $user->budgets()->create(['category_id' => $this->food->id, 'month' => '2026-12', 'limit_amount' => 500]);
        $goal = $user->savingsGoals()->create(['title' => 'Laptop', 'target_amount' => 60000, 'target_date' => '2027-06-01']);
        $goal->contributions()->create(['account_id' => $bank->id, 'amount' => 10, 'date' => '2026-12-03']);
        $user->bills()->create(['category_id' => $this->food->id, 'title' => 'Mess', 'amount' => 20, 'due_date' => '2026-12-10', 'repeat' => 'monthly', 'repeat_day' => 10])->markPaid($cash, now());
        $loan = $user->loans()->create(['person_name' => 'Rafi', 'direction' => 'lent', 'principal' => 200]);
        $loan->repayments()->create(['amount' => 50, 'date' => '2026-12-04']);

        return $user;
    }

    private function backup(User $user): array
    {
        return json_decode($this->actingAs($user)->get('/backup/download')->assertOk()
            ->assertDownload('TakaTrack-backup-2026-12-15.json')->streamedContent(), true);
    }

    private function restore(User $user, array|string $content)
    {
        return $this->actingAs($user)->from('/backup')->post('/backup/restore', [
            'backup' => UploadedFile::fake()->createWithContent('backup.json', is_string($content) ? $content : json_encode($content)),
            'confirm' => '1',
        ]);
    }

    /** The backup without the ids, so two backups can be compared. */
    private function withoutIds(array $backup): array
    {
        return array_map(fn ($rows) => collect($rows)->map(fn ($row) => array_filter(
            $row, fn ($key) => $key !== 'id' && ! str_ends_with($key, '_id'), ARRAY_FILTER_USE_KEY
        ))->sortBy(fn ($row) => json_encode($row))->values()->all(), $backup['data']);
    }

    private function balances(User $user): array
    {
        return $user->accounts()->orderBy('name')->get()->mapWithKeys(fn ($a) => [$a->name => $a->currentBalance()])->all();
    }

    public function test_csv_has_every_transaction_and_is_safe_for_excel(): void
    {
        $csv = $this->actingAs($this->user)->get('/backup/csv')->assertOk()->assertDownload('TakaTrack-transactions-2026-12-15.csv')->streamedContent();

        $this->assertStringStartsWith("\u{FEFF}Date,Type,Category,Subcategory,Account,Amount,Note\n", $csv);
        $this->assertStringContainsString("2026-12-01,Expense,Food,ফুচকা,Cash,45.25,'=1+1\n", $csv);
        $this->assertSame(4, substr_count($csv, "\n"));
    }

    public function test_csv_can_be_limited_to_dates(): void
    {
        $csv = $this->actingAs($this->user)->get('/backup/csv?from=2026-12-01&to=2026-12-01')->streamedContent();
        $this->assertSame(2, substr_count($csv, "\n"));

        $this->from('/backup')->get('/backup/csv?from=2026-12-02&to=2026-12-01')->assertRedirect('/backup')->assertSessionHasErrors('to');
    }

    public function test_restore_brings_everything_back(): void
    {
        $backup = $this->backup($this->user);
        $before = $this->balances($this->user);

        // Lose some data and add something new, then restore.
        $this->user->accounts()->first()->delete();
        $this->user->accounts()->create(['name' => 'New', 'type' => 'cash', 'opening_balance' => 5]);
        $this->restore($this->user, $backup)->assertSessionHasNoErrors()->assertRedirect('/backup');

        $this->assertSame($before, $this->balances($this->user));
        $this->assertEquals($this->withoutIds($backup), $this->withoutIds($this->backup($this->user)));
        $paid = $this->user->bills()->where('is_paid', true)->sole();
        $this->assertSame('Bill: Mess', $paid->transaction->note);
        $this->assertSame(1, $this->user->recurringRules()->sole()->transactions()->count());
        $this->assertSame($this->food->id, $this->user->categories()->sole()->parent_id);
    }

    public function test_backup_works_in_another_account_and_leaves_other_users_alone(): void
    {
        $backup = $this->backup($this->user);
        $friend = User::factory()->create();
        $this->restore($friend, $backup)->assertSessionHasNoErrors();

        $this->assertSame($this->balances($this->user), $this->balances($friend));
        $this->assertSame(3, $this->user->transactions()->count());
        $this->assertSame(0, $friend->transactions()->whereIn('account_id', $this->user->accounts()->pluck('id'))->count());
    }

    public function test_a_default_category_that_is_gone_becomes_an_own_category(): void
    {
        $backup = $this->backup($this->user);
        $this->user->deletePersonalData();
        $this->food->delete();
        $this->restore($this->user, $backup)->assertSessionHasNoErrors();

        $this->assertEqualsCanonicalizing(['Food', 'ফুচকা'], $this->user->categories()->pluck('name')->all());
        $this->assertSame(0, Category::whereNull('user_id')->count());
    }

    public function test_shared_groups_are_not_touched(): void
    {
        $backup = $this->backup($this->user);
        $this->post('/groups', ['name' => 'Flat']);
        $this->restore($this->user, $backup)->assertSessionHasNoErrors();

        $this->assertSame(1, ExpenseGroup::count());
        $this->assertSame(1, $this->user->expenseGroups()->count());
    }

    public function test_damaged_files_change_nothing(): void
    {
        $good = $this->backup($this->user);
        $before = $this->withoutIds($good);
        $change = function (callable $edit) use ($good) {
            $copy = $good;
            $edit($copy['data']);

            return $copy;
        };

        foreach ([
            'not json', '[]', '{"app":"TakaTrack"}', '{"app":"TakaTrack","version":1,"data":{}}',
            [...$good, 'version' => 2],
            $change(function (&$d) { $d['transactions'][0]['amount'] = 'abc'; }),
            $change(function (&$d) { $d['transactions'][0]['amount'] = -5; }),
            $change(function (&$d) { $d['transactions'][0]['date'] = '2026-02-31'; }),
            $change(function (&$d) { $d['transactions'][0]['account_id'] = 99999; }),
            $change(function (&$d) { $d['transactions'][0]['category_id'] = null; }),
            $change(function (&$d) { $d['transactions'][1]['id'] = $d['transactions'][0]['id']; }),
            $change(function (&$d) { $d['accounts'] = 'x'; }),
            $change(function (&$d) { $d['accounts'][0] = 'x'; }),
            $change(function (&$d) { $d['categories'][0]['parent_id'] = $d['categories'][0]['id']; }),
            $change(function (&$d) { $d['budgets'][] = ['id' => 999] + $d['budgets'][0]; }), // twice the same month: the database refuses
        ] as $i => $bad) {
            $this->restore($this->user, $bad)->assertRedirect('/backup')->assertSessionHasErrors('backup');
            $this->assertEquals($before, $this->withoutIds($this->backup($this->user)), "file $i");
            $this->travel(1)->minutes(); // the route allows 10 tries a minute
        }
    }

    public function test_restore_needs_the_checkbox_and_a_json_file(): void
    {
        $this->actingAs($this->user)->post('/backup/restore', ['backup' => UploadedFile::fake()->create('photo.png', 5)])->assertSessionHasErrors(['backup', 'confirm']);
        $this->post('/backup/restore', ['confirm' => '1'])->assertSessionHasErrors('backup');
        $this->assertSame(3, Transaction::count());
    }

    public function test_every_link_and_column_of_the_backup_exists_in_the_database(): void
    {
        $this->assertCount(11, app(BackupService::class)->createBackup($this->user)['data']);
        $this->actingAs($this->user)->get('/backup')->assertOk()->assertSee('3 transactions');
    }
}
