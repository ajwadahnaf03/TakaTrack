<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Database\Seeders\DefaultCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** R1: categories and subcategories. */
class CategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DefaultCategorySeeder::class);
    }

    public function test_index_shows_default_categories(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/categories')->assertOk()->assertSee('Food')->assertSee('Allowance');
    }

    public function test_user_can_create_category_and_subcategory_under_a_default(): void
    {
        $user = User::factory()->create();
        $food = Category::whereNull('user_id')->where('name', 'Food')->first();

        $this->actingAs($user)->post('/categories', ['name' => 'Gym', 'type' => 'expense'])->assertRedirect('/categories');
        $this->actingAs($user)->post('/categories', ['name' => 'Fuchka', 'type' => 'expense', 'parent_id' => $food->id])->assertRedirect('/categories');

        $this->assertDatabaseHas('categories', ['user_id' => $user->id, 'name' => 'Gym', 'parent_id' => null]);
        $this->assertDatabaseHas('categories', ['user_id' => $user->id, 'name' => 'Fuchka', 'parent_id' => $food->id]);
    }

    public function test_parent_must_match_type_and_be_top_level(): void
    {
        $user = User::factory()->create();
        $salary = Category::whereNull('user_id')->where('name', 'Salary')->first();
        $snacks = Category::whereNull('user_id')->where('name', 'Snacks')->first();

        $this->actingAs($user)->post('/categories', ['name' => 'A', 'type' => 'expense', 'parent_id' => $salary->id])
            ->assertSessionHasErrors('parent_id');
        $this->actingAs($user)->post('/categories', ['name' => 'B', 'type' => 'expense', 'parent_id' => $snacks->id])
            ->assertSessionHasErrors('parent_id');
    }

    public function test_user_cannot_edit_default_or_other_users_categories(): void
    {
        $user = User::factory()->create();
        $default = Category::whereNull('user_id')->first();
        $other = User::factory()->create()->categories()->create(['name' => 'Theirs', 'type' => 'expense']);

        $this->actingAs($user)->put("/categories/{$default->id}", ['name' => 'X', 'type' => $default->type])->assertForbidden();
        $this->actingAs($user)->delete("/categories/{$other->id}")->assertForbidden();
    }

    public function test_user_cannot_use_another_users_category_as_parent(): void
    {
        $other = User::factory()->create()->categories()->create(['name' => 'Theirs', 'type' => 'expense']);

        $this->actingAs(User::factory()->create())
            ->post('/categories', ['name' => 'Mine', 'type' => 'expense', 'parent_id' => $other->id])
            ->assertSessionHasErrors('parent_id');
    }

    public function test_category_in_use_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $account = $user->accounts()->create(['name' => 'Cash', 'type' => 'cash', 'opening_balance' => 0]);
        $parent = $user->categories()->create(['name' => 'Hobby', 'type' => 'expense']);
        $child = $user->categories()->create(['name' => 'Guitar', 'type' => 'expense', 'parent_id' => $parent->id]);
        $user->transactions()->create(['account_id' => $account->id, 'category_id' => $child->id, 'type' => 'expense', 'amount' => 100, 'date' => now()]);

        $this->actingAs($user)->delete("/categories/{$parent->id}")->assertSessionHasErrors('category');
        $this->assertDatabaseHas('categories', ['id' => $parent->id]);
    }

    public function test_deleting_unused_category_removes_its_subcategories(): void
    {
        $user = User::factory()->create();
        $parent = $user->categories()->create(['name' => 'Hobby', 'type' => 'expense']);
        $child = $user->categories()->create(['name' => 'Guitar', 'type' => 'expense', 'parent_id' => $parent->id]);

        $this->actingAs($user)->delete("/categories/{$parent->id}")->assertRedirect('/categories');
        $this->assertDatabaseMissing('categories', ['id' => $child->id]);
    }
}
