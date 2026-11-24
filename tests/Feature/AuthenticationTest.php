<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function createAccount(?string $role = 'user'): User
    {
        $user = User::factory()->create();

        if ($role !== null) {
            $user->role()->associate(
                Role::firstOrCreate(['name' => $role])
            );

            $user->save();
        }

        return $user;
    }

    public function test_guest_can_open_login_page(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Log in');
    }

    public function test_guest_can_open_registration_page(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Create an account');
    }

    public function test_registration_creates_and_authenticates_user(): void
    {
        $this->post('/register', [
            'name' => 'Ahmad',
            'email' => 'ahmad@example.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('movies.index'));

        $user = User::where('email', 'ahmad@example.test')
            ->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('user', $user->role->name);
        $this->assertTrue(
            Hash::check('secret123', $user->password)
        );
    }

    public function test_registration_cannot_assign_admin_role(): void
    {
        $adminRole = Role::create(['name' => 'admin']);

        $this->post('/register', [
            'name' => 'Regular User',
            'email' => 'regular@example.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'role_id' => $adminRole->id,
            'role' => 'admin',
        ])->assertRedirect(route('movies.index'));

        $user = User::where('email', 'regular@example.test')
            ->firstOrFail();

        $this->assertSame('user', $user->role->name);

        $this->get('/admin/dashboard')->assertForbidden();
    }

    public function test_duplicate_email_is_rejected(): void
    {
        $user = $this->createAccount();

        $this->post('/register', [
            'name' => 'Duplicate',
            'email' => $user->email,
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_registration_requires_name_and_valid_email(): void
    {
        $this->post('/register', [
            'name' => '',
            'email' => 'invalid-email',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertSessionHasErrors(['name', 'email']);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_requires_matching_passwords(): void
    {
        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.test',
            'password' => 'secret123',
            'password_confirmation' => 'different123',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_short_password(): void
    {
        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.test',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_user_login_redirects_to_movies(): void
    {
        $user = $this->createAccount();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('movies.index'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_login_redirects_to_dashboard(): void
    {
        $admin = $this->createAccount('admin');

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);

        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertSee($admin->name);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = $this->createAccount();

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email')
            ->assertSessionMissing('_old_input.password');

        $this->assertGuest();
    }

    public function test_login_requires_email_and_password(): void
    {
        $this->post('/login', [])
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
    }

    public function test_guests_are_redirected_from_protected_pages(): void
    {
        foreach (['/movies', '/movies/550', '/admin/dashboard'] as $url) {
            $this->get($url)
                ->assertRedirect(route('login'));
        }
    }

    public function test_non_admin_accounts_cannot_access_dashboard(): void
    {
        $this->actingAs($this->createAccount())
            ->get('/admin/dashboard')
            ->assertForbidden();

        $this->actingAs($this->createAccount(null))
            ->get('/admin/dashboard')
            ->assertForbidden();
    }

    public function test_signed_in_users_are_redirected_from_guest_pages(): void
    {
        foreach ([
            'user' => 'movies.index',
            'admin' => 'admin.dashboard',
        ] as $role => $destination) {
            $this->actingAs($this->createAccount($role));

            $this->get('/login')
                ->assertRedirect(route($destination));

            $this->get('/register')
                ->assertRedirect(route($destination));
        }
    }

    public function test_logout_clears_session_and_protects_pages(): void
    {
        $this->actingAs($this->createAccount())
            ->withSession(['private_marker' => 'secret'])
            ->post('/logout')
            ->assertRedirect(route('login'))
            ->assertSessionMissing('private_marker');

        $this->assertGuest();

        $this->get('/movies')
            ->assertRedirect(route('login'));

        $this->get('/admin/dashboard')
            ->assertRedirect(route('login'));
    }

    public function test_seeded_admin_can_log_in(): void
    {
        $this->seed(DemoSeeder::class);

        $this->post('/login', [
            'email' => 'demo-admin@example.test',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get('/admin/dashboard')->assertOk();
    }
}
