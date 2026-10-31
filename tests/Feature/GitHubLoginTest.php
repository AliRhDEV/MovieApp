<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GithubProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as GitHubUser;
use Mockery;
use Tests\TestCase;

class GitHubLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    private function mockGitHubUser(
        string $id = 'github-123',
        ?array $emails = null,
        int $status = 200
    ): void {
        $githubUser = (new GitHubUser())->map([
            'id' => $id,
            'name' => 'GitHub User',
            'nickname' => 'github-user',
            'email' => null,
        ]);

        $githubUser->token = 'fake-github-token';

        $provider = Mockery::mock(GithubProvider::class);

        $provider->shouldReceive('user')
            ->once()
            ->andReturn($githubUser);

        Socialite::shouldReceive('driver')
            ->once()
            ->with('github')
            ->andReturn($provider);

        Http::fake([
            'https://api.github.com/user/emails*' => Http::response(
                $emails ?? [
                    [
                        'email' => 'github@example.test',
                        'primary' => true,
                        'verified' => true,
                        'visibility' => 'private',
                    ],
                ],
                $status
            ),
        ]);
    }

    public function test_github_login_button_is_visible(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Continue with GitHub')
            ->assertSee(route('auth.github'), false);
    }

    public function test_private_verified_email_can_create_a_regular_account(): void
    {
        $this->mockGitHubUser();

        $this->get('/auth/github/callback')
            ->assertRedirect(route('movies.index'));

        $user = User::where('email', 'github@example.test')
            ->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('user', $user->role->name);
        $this->assertNull($user->password);
        $this->assertNotNull($user->email_verified_at);

        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'github',
            'provider_user_id' => 'github-123',
        ]);

        Http::assertSent(
            fn ($request) => $request->hasHeader(
                'Authorization',
                'Bearer fake-github-token'
            ) && str_starts_with(
                $request->url(),
                'https://api.github.com/user/emails'
            )
        );
    }

    public function test_existing_google_user_is_linked_without_duplication(): void
    {
        $user = User::factory()->create([
            'email' => 'github@example.test',
            'password' => null,
        ]);

        $user->socialAccounts()->create([
            'provider' => 'google',
            'provider_user_id' => 'google-existing',
        ]);

        $this->mockGitHubUser();

        $this->get('/auth/github/callback')
            ->assertRedirect(route('movies.index'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('social_accounts', 2);

        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'google-existing',
        ]);

        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'github',
            'provider_user_id' => 'github-123',
        ]);
    }

    public function test_linking_preserves_existing_password_and_admin_role(): void
    {
        $user = User::factory()->create([
            'email' => 'github@example.test',
        ]);

        $user->role()->associate(
            Role::firstOrCreate(['name' => 'admin'])
        );
        $user->save();

        $originalPassword = $user->getRawOriginal('password');

        $this->mockGitHubUser();

        $this->get('/auth/github/callback')
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);

        $user->refresh();

        $this->assertSame('admin', $user->role->name);
        $this->assertSame(
            $originalPassword,
            $user->getRawOriginal('password')
        );
        $this->assertDatabaseCount('users', 1);
    }

    public function test_returning_github_user_does_not_create_duplicates(): void
    {
        $user = User::factory()->create();

        $user->socialAccounts()->create([
            'provider' => 'github',
            'provider_user_id' => 'github-123',
        ]);

        $this->mockGitHubUser();

        $this->get('/auth/github/callback')
            ->assertRedirect(route('movies.index'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('social_accounts', 1);
    }

    public function test_linked_identity_takes_priority_over_email(): void
    {
        $linkedUser = User::factory()->create();

        User::factory()->create([
            'email' => 'github@example.test',
        ]);

        $linkedUser->socialAccounts()->create([
            'provider' => 'github',
            'provider_user_id' => 'github-123',
        ]);

        $this->mockGitHubUser();

        $this->get('/auth/github/callback')
            ->assertRedirect(route('movies.index'));

        $this->assertAuthenticatedAs($linkedUser);
        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseCount('social_accounts', 1);
    }

    public function test_blocked_existing_user_cannot_be_linked(): void
    {
        $user = User::factory()->create([
            'email' => 'github@example.test',
        ]);

        $user->is_blocked = true;
        $user->save();

        $this->mockGitHubUser();

        $this->from('/login')
            ->get('/auth/github/callback')
            ->assertRedirect('/login')
            ->assertSessionHasErrors([
                'email' => 'Your account has been blocked. Please contact an administrator.',
            ]);

        $this->assertGuest();
        $this->assertDatabaseCount('social_accounts', 0);
    }

    public function test_blocked_linked_user_cannot_log_in(): void
    {
        $user = User::factory()->create();

        $user->is_blocked = true;
        $user->save();

        $user->socialAccounts()->create([
            'provider' => 'github',
            'provider_user_id' => 'github-123',
        ]);

        $this->mockGitHubUser();

        $this->from('/login')
            ->get('/auth/github/callback')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseCount('social_accounts', 1);
    }

    public function test_unverified_primary_email_is_rejected(): void
    {
        $this->mockGitHubUser(emails: [
            [
                'email' => 'unverified@example.test',
                'primary' => true,
                'verified' => false,
            ],
            [
                'email' => 'secondary@example.test',
                'primary' => false,
                'verified' => true,
            ],
        ]);

        $this->get('/auth/github/callback')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('social_accounts', 0);
    }

    public function test_missing_email_is_rejected(): void
    {
        $this->mockGitHubUser(emails: []);

        $this->get('/auth/github/callback')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_email_api_failure_does_not_create_an_account(): void
    {
        $this->mockGitHubUser(
            emails: ['message' => 'Forbidden'],
            status: 403
        );

        $this->get('/auth/github/callback')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('social_accounts', 0);
    }

    public function test_different_identity_cannot_replace_existing_github_link(): void
    {
        $user = User::factory()->create([
            'email' => 'github@example.test',
        ]);

        $user->socialAccounts()->create([
            'provider' => 'github',
            'provider_user_id' => 'original-github-id',
        ]);

        $this->mockGitHubUser('different-github-id');

        $this->from('/login')
            ->get('/auth/github/callback')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'github',
            'provider_user_id' => 'original-github-id',
        ]);

        $this->assertDatabaseCount('social_accounts', 1);
    }

    public function test_cancelled_sign_in_returns_to_login(): void
    {
        Socialite::shouldReceive('driver')->never();

        $this->get('/auth/github/callback?error=access_denied')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        Http::assertNothingSent();
    }

    public function test_invalid_session_state_is_rejected(): void
    {
        $provider = Mockery::mock(GithubProvider::class);

        $provider->shouldReceive('user')
            ->once()
            ->andThrow(new InvalidStateException());

        Socialite::shouldReceive('driver')
            ->once()
            ->with('github')
            ->andReturn($provider);

        $this->get('/auth/github/callback')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
        Http::assertNothingSent();
    }
}