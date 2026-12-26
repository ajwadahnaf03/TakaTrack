<?php

namespace Tests\Feature;

use App\Models\ExpenseGroup;
use App\Models\GroupMember;
use App\Models\SharedExpense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** R12 groups, R13 splitting, R14 settlements. */
class ExpenseGroupTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;
    private User $bob;
    private User $cat;
    private ExpenseGroup $group;

    /** Member ids of Ana (creator), Bob and Cat. */
    private int $a;
    private int $b;
    private int $c;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-15 12:00:00');
        [$this->ana, $this->bob, $this->cat] = User::factory()->count(3)->sequence(
            ['name' => 'Ana'], ['name' => 'Bob'], ['name' => 'Cat']
        )->create()->all();

        $this->actingAs($this->ana)->post('/groups', ['name' => 'Flat 4B'])->assertSessionHasNoErrors();
        $this->group = ExpenseGroup::sole();
        foreach ([$this->bob, $this->cat] as $user) {
            $this->post($this->url('members'), ['email' => $user->email])->assertSessionHasNoErrors();
        }
        [$this->a, $this->b, $this->c] = $this->group->members()->orderBy('id')->pluck('id')->all();
    }

    private function url(string $path = ''): string
    {
        return rtrim("/groups/{$this->group->id}/{$path}", '/');
    }

    private function expense(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Groceries', 'total_amount' => '100', 'date' => '2026-12-14', 'paid_by_member_id' => $this->a,
            'split_type' => 'equal', 'participants' => [$this->a, $this->b, $this->c],
        ], $overrides);
    }

    private function shares(): array
    {
        return SharedExpense::latest('id')->first()->splits()->orderBy('member_id')->pluck('share_amount')->map(fn ($s) => (float) $s)->all();
    }

    private function balances(): array
    {
        return array_values($this->group->balances());
    }

    public function test_group_pages_open_for_members_and_only_for_members(): void
    {
        $this->post($this->url('expenses'), $this->expense());

        foreach (['', 'expenses/create', 'settlements'] as $page) {
            $this->actingAs($this->bob)->get($this->url($page))->assertOk();
            $this->actingAs(User::factory()->create())->get($this->url($page))->assertForbidden();
        }
        $this->post($this->url('expenses'), $this->expense())->assertForbidden();
        $this->post($this->url('settlements'), ['from_member_id' => $this->b, 'to_member_id' => $this->a, 'amount' => 1, 'date' => '2026-12-15'])->assertForbidden();
        $this->get('/groups')->assertOk()->assertDontSee('Flat 4B');
        $this->actingAs($this->bob)->get('/groups')->assertOk()->assertSee('Flat 4B')->assertSee('33.33');
    }

    public function test_only_the_creator_manages_the_group(): void
    {
        $this->actingAs($this->bob);
        $this->get($this->url('edit'))->assertForbidden();
        $this->put($this->url(), ['name' => 'X'])->assertForbidden();
        $this->delete($this->url())->assertForbidden();
        $this->post($this->url('members'), ['email' => User::factory()->create()->email])->assertForbidden();
        $this->delete($this->url("members/{$this->c}"))->assertForbidden();

        $this->actingAs($this->ana)->put($this->url(), ['name' => 'Flat 5A'])->assertSessionHasNoErrors();
        $this->assertSame('Flat 5A', $this->group->fresh()->name);
    }

    public function test_members_are_added_by_the_email_of_an_existing_account(): void
    {
        $this->post($this->url('members'), ['email' => 'nobody@example.com'])->assertSessionHasErrors('email');
        $this->post($this->url('members'), ['email' => $this->bob->email])->assertSessionHasErrors('email');
        $this->assertDatabaseCount('group_members', 3);
    }

    public function test_equal_split_always_adds_up_to_the_total(): void
    {
        $this->post($this->url('expenses'), $this->expense())->assertSessionHasNoErrors();
        $this->assertSame([33.34, 33.33, 33.33], $this->shares());
        $this->assertSame([66.66, -33.33, -33.33], $this->balances());

        // Only two of the three members take part.
        $this->post($this->url('expenses'), $this->expense(['participants' => [$this->b, $this->c]]))->assertSessionHasNoErrors();
        $this->assertSame([50.0, 50.0], $this->shares());
    }

    public function test_exact_split_must_match_the_total(): void
    {
        $data = $this->expense(['split_type' => 'exact']);

        $this->post($this->url('expenses'), $data + ['exact' => [$this->a => '20', $this->b => '79.99', $this->c => '']])->assertSessionHasErrors('split');
        $this->post($this->url('expenses'), $data + ['exact' => [$this->a => '20.01', $this->b => '79.99', $this->c => '']])->assertSessionHasNoErrors();
        $this->assertSame([20.01, 79.99], $this->shares());
    }

    public function test_percent_split_must_reach_100_and_can_be_edited(): void
    {
        $data = $this->expense(['split_type' => 'percent', 'total_amount' => '50']);

        $this->post($this->url('expenses'), $data + ['percent' => [$this->a => 50, $this->b => 49]])->assertSessionHasErrors('split');

        $percent = [$this->a => '33.33', $this->b => '33.33', $this->c => '33.34'];
        $this->post($this->url('expenses'), $data + ['percent' => $percent])->assertSessionHasNoErrors();
        $this->assertSame([16.66, 16.67, 16.67], collect($this->shares())->sort()->values()->all());

        // The form shows the percentages again, not numbers calculated back from the taka.
        $expense = SharedExpense::sole();
        $this->get($this->url("expenses/{$expense->id}/edit"))->assertOk()->assertSee('value="33.34"', false);
        $this->put($this->url("expenses/{$expense->id}"), $this->expense(['total_amount' => '90']))->assertSessionHasNoErrors();
        $this->assertSame([30.0, 30.0, 30.0], $this->shares());
        $this->assertDatabaseCount('expense_splits', 3);
    }

    public function test_wrong_members_and_empty_splits_are_refused(): void
    {
        $this->actingAs($this->bob)->post('/groups', ['name' => 'Other']);
        $stranger = GroupMember::latest('id')->value('id');

        $this->actingAs($this->ana);
        $this->post($this->url('expenses'), $this->expense(['participants' => [$this->a, $stranger]]))->assertSessionHasErrors('participants.1');
        $this->post($this->url('expenses'), $this->expense(['participants' => []]))->assertSessionHasErrors('participants');
        $this->post($this->url('expenses'), $this->expense(['paid_by_member_id' => $stranger]))->assertSessionHasErrors('paid_by_member_id');
        $this->post($this->url('expenses'), $this->expense(['split_type' => 'exact', 'exact' => [$stranger => 100]]))->assertSessionHasErrors('split');
        $this->assertDatabaseCount('shared_expenses', 0);
    }

    public function test_simplified_debts_and_payments_bring_everyone_to_zero(): void
    {
        // Ana pays 90 for all, Bob pays 60 for Bob and Cat: Ana +60, Bob 0, Cat -60.
        $this->post($this->url('expenses'), $this->expense(['total_amount' => 90]));
        $this->post($this->url('expenses'), $this->expense(['total_amount' => 60, 'paid_by_member_id' => $this->b, 'participants' => [$this->b, $this->c]]));
        $this->assertSame([60.0, 0.0, -60.0], $this->balances());

        $page = $this->get($this->url('settlements'))->assertOk();
        $this->assertCount(1, $page->viewData('payments'));
        $this->assertSame([$this->c, $this->a, 60.0], [
            $page->viewData('payments')[0]['from']->id, $page->viewData('payments')[0]['to']->id, $page->viewData('payments')[0]['amount'],
        ]);

        $pay = fn (int $from, int $to, $amount) => $this->post($this->url('settlements'), ['from_member_id' => $from, 'to_member_id' => $to, 'amount' => $amount, 'date' => '2026-12-15']);
        $pay($this->c, $this->a, '60.01')->assertSessionHasErrors('amount');
        $pay($this->a, $this->c, 10)->assertSessionHasErrors('amount');
        $pay($this->c, $this->a, 25)->assertSessionHasNoErrors();
        $this->assertSame([35.0, 0.0, -35.0], $this->balances());
        $pay($this->c, $this->a, 35)->assertSessionHas('success', 'Payment recorded. Everyone is settled up!');
        $this->get($this->url('settlements'))->assertSee('Everyone is settled up');

        // Deleting a payment opens the debt again.
        $this->delete($this->url('settlements/'.$this->group->settlements()->latest('id')->value('id')))->assertSessionHasNoErrors();
        $this->assertSame([35.0, 0.0, -35.0], $this->balances());
    }

    public function test_members_leave_only_with_a_zero_balance_and_history_stays(): void
    {
        $this->post($this->url('expenses'), $this->expense(['total_amount' => 60, 'participants' => [$this->a, $this->b]]));
        $expense = SharedExpense::sole();

        $this->delete($this->url("members/{$this->b}"))->assertSessionHasErrors('group'); // owes 30
        $this->delete($this->url("members/{$this->a}"))->assertSessionHasErrors('group'); // the creator
        $this->delete($this->url())->assertSessionHasErrors('group'); // not settled

        // Cat never shared anything, so the row is really deleted.
        $this->actingAs($this->cat)->delete($this->url("members/{$this->c}"))->assertRedirect('/groups');
        $this->assertDatabaseMissing('group_members', ['id' => $this->c]);

        $this->actingAs($this->bob)->post($this->url('settlements'), ['from_member_id' => $this->b, 'to_member_id' => $this->a, 'amount' => 30, 'date' => '2026-12-15']);
        $this->delete($this->url("members/{$this->b}"))->assertRedirect('/groups');
        $this->get($this->url())->assertForbidden();

        // Bob's old expense is still there, but locked.
        $this->actingAs($this->ana)->get($this->url())->assertOk()->assertSee('Bob: ৳30.00');
        $this->delete($this->url("expenses/{$expense->id}"))->assertSessionHasErrors('group');
        $this->put($this->url("expenses/{$expense->id}"), $this->expense(['participants' => [$this->a]]))->assertSessionHasErrors('group');
        $this->delete($this->url('settlements/'.$this->group->settlements()->value('id')))->assertSessionHasErrors('group');
        $this->assertSame([0.0, 0.0], $this->balances());

        // Coming back uses the same member row.
        $this->post($this->url('members'), ['email' => $this->bob->email])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('group_members', 2);

        $this->delete($this->url())->assertRedirect('/groups');
        $this->assertDatabaseCount('shared_expenses', 0);
    }

    public function test_an_expense_of_another_group_is_not_found(): void
    {
        $this->post($this->url('expenses'), $this->expense());
        $this->post('/groups', ['name' => 'Other']);
        $other = ExpenseGroup::latest('id')->first();

        $this->get("/groups/{$other->id}/expenses/".SharedExpense::sole()->id.'/edit')->assertNotFound();
        $this->delete("/groups/{$other->id}/members/{$this->b}")->assertNotFound();
    }
}
