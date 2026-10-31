<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    private function mockGoogleUser(
        string $id = 'google-123',
        string $email = 'google@example.test',
        bool $verified = true
    ): void {
        $googleUser = (new GoogleUser())
            ->setRaw([
                'sub' => $id,
                'email' => $email,
                'email_verified' => $verified,
            ])
            ->map([
                'id' => $id,
                'name' => 'Google User',
                'email' => $email,
            ]);

        $provider = Mockery::mock(GoogleProvider::class);

        $provider->shouldReceive('user')
            ->once()
            ->andReturn($googleUser);

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);
    }

    public function test_google_login_button_is_visible(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Continue with Google')
            ->assertSee(route('auth.google'), false);
    }

    public function test_google_callback_creates_a_regular_account(): void
    {
        $this->mockGoogleUser();

        $this->get('/auth/google/callback')
            ->assertRedirect(route('movies.index'));

        $user = User::where('email', 'google@example.test')
            ->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('user', $user->role->name);
        $this->assertNull($user->password);
        $this->assertNotNull($user->email_verified_at);

        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'google-123',
        ]);
    }

    public function test_existing_account_is_linked_without_changing_password_or_role(): void
    {
        $user = User::factory()->create([
            'email' => 'existing@example.test',
        ]);

        $user->role()->associate(
            Role::firstOrCreate(['name' => 'admin'])
        );
        $user->save();

        $originalPassword = $user->getRawOriginal('password');

        $this->mockGoogleUser('google-existing', $user->email);

        $this->get('/auth/google/callback')
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);

        $user->refresh();

        $this->assertSame(
            $originalPassword,
            $user->getRawOriginal('password')
        );

        $this->assertSame('admin', $user->role->name);

        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'google-existing',
        ]);
    }

    public function test_returning_google_user_does_not_create_duplicates(): void
    {
        $user = User::factory()->create();

        $user->socialAccounts()->create([
            'provider' => 'google',
            'provider_user_id' => 'google-returning',
        ]);

        $this->mockGoogleUser('google-returning', $user->email);

        $this->get('/auth/google/callback')
            ->assertRedirect(route('movies.index'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('social_accounts', 1);
    }

    public function test_linked_google_identity_takes_priority_over_email(): void
    {
        $linkedUser = User::factory()->create();
        $otherUser = User::factory()->create();

        $linkedUser->socialAccounts()->create([
            'provider' => 'google',
            'provider_user_id' => 'google-linked',
        ]);

        $this->mockGoogleUser('google-linked', $otherUser->email);

        $this->get('/auth/google/callback')
            ->assertRedirect(route('movies.index'));

        $this->assertAuthenticatedAs($linkedUser);
        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseCount('social_accounts', 1);
    }

    public function test_blocked_existing_account_cannot_be_linked(): void
    {
        $user = User::factory()->create();

        $user->is_blocked = true;
        $user->save();

        $this->mockGoogleUser('google-blocked', $user->email);

        $this->from('/login')
            ->get('/auth/google/callback')
            ->assertRedirect('/login')
            ->assertSessionHasErrors([
                'email' => 'Your account has been blocked. Please contact an administrator.',
            ]);

        $this->assertGuest();
        $this->assertDatabaseCount('social_accounts', 0);
    }

    public function test_blocked_linked_account_cannot_log_in(): void
    {
        $user = User::factory()->create();

        $user->is_blocked = true;
        $user->save();

        $user->socialAccounts()->create([
            'provider' => 'google',
            'provider_user_id' => 'google-blocked-linked',
        ]);

        $this->mockGoogleUser('google-blocked-linked', $user->email);

        $this->from('/login')
            ->get('/auth/google/callback')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseCount('social_accounts', 1);
    }

    public function test_unverified_email_is_rejected(): void
    {
        $this->mockGoogleUser(
            'google-unverified',
            'unverified@example.test',
            false
        );

        $this->get('/auth/google/callback')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('social_accounts', 0);
    }

    public function test_different_google_identity_cannot_replace_existing_link(): void
    {
        $user = User::factory()->create();

        $user->socialAccounts()->create([
            'provider' => 'google',
            'provider_user_id' => 'original-google-id',
        ]);

        $this->mockGoogleUser('different-google-id', $user->email);

        $this->from('/login')
            ->get('/auth/google/callback')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'original-google-id',
        ]);

        $this->assertDatabaseCount('social_accounts', 1);
    }

    public function test_cancelled_google_sign_in_returns_to_login(): void
    {
        Socialite::shouldReceive('driver')->never();

        $this->get('/auth/google/callback?error=access_denied')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_invalid_session_state_is_rejected(): void
    {
        $provider = Mockery::mock(GoogleProvider::class);

        $provider->shouldReceive('user')
            ->once()
            ->andThrow(new InvalidStateException());

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);

        $this->get('/auth/google/callback')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }
}