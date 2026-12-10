<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_gets_a_cash_account(): void
    {
        $this->post('/register', [
            'name' => 'Rafi',
            'email' => 'rafi@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect('/dashboard');

        $user = User::where('email', 'rafi@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('user', $user->fresh()->role);
        $this->assertSame(1, $user->accounts()->count());
    }

    public function test_registration_rejects_duplicate_email_and_short_password(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post('/register', [
            'name' => 'X', 'email' => 'taken@example.com',
            'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_user_can_log_in_and_out(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-pass'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_blocked_user_cannot_log_in(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);
        $user->forceFill(['is_blocked' => true])->save();

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/transactions')->assertRedirect('/login');
    }

    public function test_dashboard_loads_for_logged_in_user(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk()->assertSee('Total balance');
    }
}
