<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    private function createAccount(
        string $role = 'user',
        bool $blocked = false
    ): User {
        $user = User::factory()->create();

        $user->role()->associate(
            Role::firstOrCreate(['name' => $role])
        );

        $user->is_blocked = $blocked;
        $user->save();

        return $user;
    }

    public function test_blocked_accounts_cannot_log_in(): void
    {
        foreach (['user', 'admin'] as $role) {
            $user = $this->createAccount($role, true);

            $this->from('/login')->post('/login', [
                'email' => $user->email,
                'password' => 'password',
            ])
                ->assertRedirect('/login')
                ->assertSessionHasErrors([
                    'email' => 'Your account has been blocked. Please contact an administrator.',
                ])
                ->assertSessionMissing('_old_input.password');

            $this->assertGuest();
        }
    }

    public function test_blocked_account_with_wrong_password_gets_credentials_error(): void
    {
        $user = $this->createAccount('user', true);

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors([
            'email' => 'These credentials do not match our records.',
        ]);

        $this->assertGuest();
    }

    public function test_blocking_a_signed_in_user_clears_their_session(): void
    {
        $user = $this->createAccount();

        $this->actingAs($user);

        $user->is_blocked = true;
        $user->save();

        $this->withSession(['private_marker' => 'secret'])
            ->get('/watchlist')
            ->assertRedirect(route('login'))
            ->assertSessionMissing('private_marker')
            ->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->get('/login')
            ->assertOk()
            ->assertSee(
                'Your account has been blocked. Please contact an administrator.'
            );
    }

    public function test_blocked_admin_cannot_access_dashboard(): void
    {
        $admin = $this->createAccount('admin', true);

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_blocked_session_can_reach_login_without_redirect_loop(): void
    {
        $user = $this->createAccount('user', true);

        $this->actingAs($user)
            ->get('/login')
            ->assertRedirect(route('login'));

        $this->assertGuest();

        $this->get('/login')->assertOk();
    }

    public function test_admin_dashboard_displays_shared_navigation(): void
    {
        $admin = $this->createAccount('admin');

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('aria-label="Administration"', false)
            ->assertSee('Dashboard')
            ->assertSee('Users')
            ->assertSee('Reviews')
            ->assertSee('Movies');
    }
}
