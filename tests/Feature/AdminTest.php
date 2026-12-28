<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ExpenseGroup;
use App\Models\SharedExpense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** R20: admin area. */
class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $ana;
    private User $bob;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-15 12:00:00');
        $this->admin = User::factory()->create(['name' => 'Boss']);
        $this->admin->forceFill(['role' => User::ROLE_ADMIN])->save();
        $this->ana = User::factory()->create(['name' => 'Ana', 'email' => 'ana@example.com']);
        $this->bob = User::factory()->create(['name' => 'Bob', 'email' => 'bob@example.com']);
    }

    private function entry(User $user, Category $category)
    {
        $account = $user->accounts()->create(['name' => 'Cash', 'type' => 'cash', 'opening_balance' => 0]);

        return $user->transactions()->create(['account_id' => $account->id, 'category_id' => $category->id, 'type' => $category->type, 'amount' => 987.65, 'date' => '2026-12-01', 'note' => 'my secret']);
    }

    /** Ana creates a group with Bob, and Ana pays 100 that is split between them. */
    private function sharedGroup(): ExpenseGroup
    {
        $this->actingAs($this->ana)->post('/groups', ['name' => 'Flat']);
        $group = ExpenseGroup::sole();
        $this->post("/groups/{$group->id}/members", ['email' => 'bob@example.com']);
        [$a, $b] = $group->members()->orderBy('id')->pluck('id')->all();
        $this->post("/groups/{$group->id}/expenses", ['title' => 'Rice', 'total_amount' => '100', 'date' => '2026-12-14', 'paid_by_member_id' => $a, 'split_type' => 'equal', 'participants' => [$a, $b]])->assertSessionHasNoErrors();

        return $group;
    }

    private function settle(ExpenseGroup $group): void
    {
        [$a, $b] = $group->members()->orderBy('id')->pluck('id')->all();
        $this->actingAs($this->bob)->post("/groups/{$group->id}/settlements", ['from_member_id' => $b, 'to_member_id' => $a, 'amount' => '50', 'date' => '2026-12-15'])->assertSessionHasNoErrors();
    }

    public function test_only_admins_get_in(): void
    {
        $category = Category::create(['name' => 'Food', 'type' => 'expense']);
        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs($this->ana);
        foreach (['/admin', '/admin/users', '/admin/categories', '/admin/categories/create', "/admin/categories/{$category->id}/edit"] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->put("/admin/users/{$this->bob->id}/block")->assertForbidden();
        $this->delete("/admin/users/{$this->bob->id}")->assertForbidden();
        $this->post('/admin/categories', ['name' => 'X', 'type' => 'expense'])->assertForbidden();
        $this->delete("/admin/categories/{$category->id}")->assertForbidden();
        $this->get('/dashboard')->assertDontSee('/admin"', false);
        $this->actingAs($this->admin)->get('/dashboard')->assertSee('/admin"', false);
    }

    public function test_dashboard_counts_usage_without_private_data(): void
    {
        $this->entry($this->ana, Category::create(['name' => 'Food', 'type' => 'expense']));
        $page = $this->actingAs($this->admin)->get('/admin')->assertOk()->assertDontSee('987.65')->assertDontSee('my secret');

        $this->assertSame([3, 1, 0], [$page->viewData('users'), $page->viewData('activeUsers'), $page->viewData('blocked')]);
        $this->assertSame([0, 0, 0, 0, 0, 3], $page->viewData('userChart')['series'][0]['values']->all());
        $this->assertSame('Dec 2026', $page->viewData('userChart')['labels']->last());
    }

    public function test_users_can_be_searched_blocked_and_unblocked(): void
    {
        $this->actingAs($this->admin)->get('/admin/users?q=ana@')->assertOk()->assertSee('Ana')->assertDontSee('bob@example.com');
        $this->put("/admin/users/{$this->ana->id}/block")->assertSessionHasNoErrors();
        $this->get('/admin/users?status=blocked')->assertSee('ana@example.com')->assertDontSee('bob@example.com');

        $this->actingAs($this->ana->fresh())->get('/dashboard')->assertRedirect('/login');

        $this->actingAs($this->admin)->put("/admin/users/{$this->ana->id}/unblock");
        $this->actingAs($this->ana->fresh())->get('/dashboard')->assertOk();
    }

    public function test_admins_cannot_be_blocked_or_deleted(): void
    {
        $this->actingAs($this->admin)->put("/admin/users/{$this->admin->id}/block")->assertForbidden();
        $this->delete("/admin/users/{$this->admin->id}")->assertForbidden();
        $this->assertFalse($this->admin->fresh()->is_blocked);
    }

    public function test_deleting_a_user_removes_their_data(): void
    {
        $own = $this->ana->categories()->create(['name' => 'Cats', 'type' => 'expense']);
        $this->entry($this->ana, $own);
        $this->actingAs($this->admin)->delete("/admin/users/{$this->ana->id}")->assertSessionHasNoErrors();

        $this->assertModelMissing($this->ana);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('accounts', 0);
        $this->assertModelMissing($own);
        $this->assertModelExists($this->bob);
    }

    public function test_a_user_with_open_group_debts_is_not_deleted(): void
    {
        $this->sharedGroup();
        $this->entry($this->ana, Category::create(['name' => 'Food', 'type' => 'expense']));
        $this->actingAs($this->admin)->delete("/admin/users/{$this->ana->id}")->assertSessionHasErrors('user');

        $this->assertModelExists($this->ana);
        $this->assertSame(1, $this->ana->transactions()->count());
    }

    public function test_deleting_a_group_creator_keeps_the_history_of_the_others(): void
    {
        $group = $this->sharedGroup();
        $this->settle($group);
        $this->actingAs($this->admin)->delete("/admin/users/{$this->ana->id}")->assertSessionHasNoErrors();

        $this->assertSame($this->bob->id, $group->fresh()->created_by);
        $this->assertSame(1, SharedExpense::count());
        $this->assertTrue($group->fresh()->isSettled());
        $this->actingAs($this->bob)->get("/groups/{$group->id}")->assertOk()->assertSee('Deleted user')->assertDontSee('Ana');
        $this->get("/groups/{$group->id}/settlements")->assertOk();

        // The old account is gone for the admin, and the email can be used again.
        $this->actingAs($this->admin)->get('/admin/users')->assertDontSee('Deleted user')->assertDontSee('ana@example.com');
        $this->put("/admin/users/{$this->ana->id}/unblock")->assertNotFound();
        $this->post('/logout');
        $this->post('/register', ['name' => 'Ana 2', 'email' => 'ana@example.com', 'password' => 'password123', 'password_confirmation' => 'password123'])->assertSessionHasNoErrors();
        $this->assertAuthenticated();
    }

    public function test_when_the_last_member_is_deleted_the_group_goes_too(): void
    {
        $group = $this->sharedGroup();
        $this->settle($group);
        $this->actingAs($this->admin)->delete("/admin/users/{$this->ana->id}");
        $this->delete("/admin/users/{$this->bob->id}")->assertSessionHasNoErrors();

        $this->assertModelMissing($group);
        $this->assertModelMissing($this->bob);
    }

    public function test_default_categories_can_be_managed(): void
    {
        $this->actingAs($this->admin)->post('/admin/categories', ['name' => 'Pets', 'type' => 'expense'])->assertSessionHasNoErrors();
        $pets = Category::sole();
        $this->assertTrue($pets->isDefault());
        $this->post('/admin/categories', ['name' => 'Pets', 'type' => 'expense'])->assertSessionHasErrors('name');
        $this->post('/admin/categories', ['name' => 'Vet', 'type' => 'income', 'parent_id' => $pets->id])->assertSessionHasErrors('parent_id');
        $this->post('/admin/categories', ['name' => 'Vet', 'type' => 'expense', 'parent_id' => $pets->id])->assertSessionHasNoErrors();
        $vet = $pets->children()->sole();

        $this->get('/admin/categories')->assertOk()->assertSee('Vet');
        $this->get("/admin/categories/{$vet->id}/edit")->assertOk();
        $this->put("/admin/categories/{$vet->id}", ['name' => 'Doctor', 'type' => 'expense', 'parent_id' => $pets->id])->assertSessionHasNoErrors();
        $this->assertSame('Doctor', $vet->fresh()->name);
        $this->put("/admin/categories/{$pets->id}", ['name' => 'Pets', 'type' => 'income'])->assertSessionHasErrors('type');

        $this->delete("/admin/categories/{$pets->id}")->assertSessionHasErrors('category');
        $this->delete("/admin/categories/{$vet->id}")->assertSessionHasNoErrors();
        $this->delete("/admin/categories/{$pets->id}")->assertSessionHasNoErrors();
        $this->assertSame(0, Category::count());
    }

    public function test_used_and_private_categories_are_protected(): void
    {
        $food = Category::create(['name' => 'Food', 'type' => 'expense']);
        $this->entry($this->ana, $food);
        $private = $this->ana->categories()->create(['name' => 'Hidden hobby', 'type' => 'expense']);

        $this->actingAs($this->admin)->delete("/admin/categories/{$food->id}")->assertSessionHasErrors('category');
        $this->get('/admin/categories')->assertDontSee('Hidden hobby');
        $this->get("/admin/categories/{$private->id}/edit")->assertNotFound();
        $this->delete("/admin/categories/{$private->id}")->assertNotFound();
        $this->post('/admin/categories', ['name' => 'X', 'type' => 'expense', 'parent_id' => $private->id])->assertSessionHasErrors('parent_id');
    }
}
