<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    private function resetData(User $user, string $token): array
    {
        return [
            'email' => $user->email,
            'token' => $token,
            'password' => 'new-secret123',
            'password_confirmation' => 'new-secret123',
        ];
    }

    public function test_guest_can_open_forgot_password_form(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Send reset link');

        $this->get(route('login'))
            ->assertSee('Forgot password?');
    }

    public function test_existing_user_receives_a_reset_notification(): void
    {
        $user = User::factory()->create();

        $this->post(route('password.email'), [
            'email' => $user->email,
        ])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        Notification::assertSentTo(
            $user,
            ResetPassword::class,
            function (ResetPassword $notification) use ($user) {
                return Password::broker('users')->tokenExists(
                    $user,
                    $notification->token
                );
            }
        );
    }

    public function test_unknown_email_gets_the_same_response(): void
    {
        $user = User::factory()->create();

        $this->post(route('password.email'), [
            'email' => $user->email,
        ])->assertRedirect(route('password.request'));

        $existingMessage = session('status');

        Notification::fake();

        $this->post(route('password.email'), [
            'email' => 'unknown@example.test',
        ])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', $existingMessage)
            ->assertSessionHasNoErrors();

        Notification::assertNothingSent();
    }

    public function test_invalid_email_is_rejected(): void
    {
        $this->post(route('password.email'), [
            'email' => 'invalid-email',
        ])->assertSessionHasErrors('email');

        Notification::assertNothingSent();
    }

    public function test_blocked_user_does_not_receive_reset_notification(): void
    {
        $user = User::factory()->create();
        $user->is_blocked = true;
        $user->save();

        $this->post(route('password.email'), [
            'email' => $user->email,
        ])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        Notification::assertNothingSent();
    }

    public function test_reset_notifications_are_throttled_per_account(): void
    {
        $user = User::factory()->create();

        for ($attempt = 0; $attempt < 2; $attempt++) {
            $this->post(route('password.email'), [
                'email' => $user->email,
            ])
                ->assertRedirect(route('password.request'))
                ->assertSessionHasNoErrors();
        }

        Notification::assertSentToTimes($user, ResetPassword::class, 1);
    }

    public function test_guest_can_open_reset_form(): void
    {
        $user = User::factory()->create();
        $token = Password::broker('users')->createToken($user);

        $this->get(route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ]))
            ->assertOk()
            ->assertSee('Reset password')
            ->assertSee($user->email);
    }

    public function test_valid_token_resets_password_and_is_deleted(): void
    {
        $user = User::factory()->create();
        $oldRememberToken = $user->remember_token;
        $token = Password::broker('users')->createToken($user);

        $this->post(
            route('password.update'),
            $this->resetData($user, $token)
        )
            ->assertRedirect(route('login'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        $user->refresh();

        $this->assertTrue(Hash::check('new-secret123', $user->password));
        $this->assertFalse(Hash::check('password', $user->password));
        $this->assertNotSame($oldRememberToken, $user->remember_token);
        $this->assertGuest();

        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => $user->email,
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'new-secret123',
        ])->assertRedirect(route('movies.index'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_used_token_cannot_be_reused(): void
    {
        $user = User::factory()->create();
        $token = Password::broker('users')->createToken($user);

        $this->post(
            route('password.update'),
            $this->resetData($user, $token)
        )->assertRedirect(route('login'));

        $data = $this->resetData($user, $token);
        $data['password'] = 'another-secret123';
        $data['password_confirmation'] = 'another-secret123';

        $this->from(route('password.request'))
            ->post(route('password.update'), $data)
            ->assertSessionHasErrors('email');

        $this->assertTrue(
            Hash::check('new-secret123', $user->fresh()->password)
        );
    }

    public function test_expired_token_is_rejected(): void
    {
        $user = User::factory()->create();
        $originalPassword = $user->password;
        $token = Password::broker('users')->createToken($user);

        $expiry = (int) config('auth.passwords.users.expire');
        $this->travel($expiry + 1)->minutes();

        $this->from(route('password.request'))
            ->post(
                route('password.update'),
                $this->resetData($user, $token)
            )
            ->assertSessionHasErrors('email');

        $this->assertSame($originalPassword, $user->fresh()->password);
        $this->assertGuest();
    }

    public function test_invalid_token_is_rejected(): void
    {
        $user = User::factory()->create();
        $originalPassword = $user->password;

        $this->from(route('password.request'))
            ->post(
                route('password.update'),
                $this->resetData($user, 'invalid-token')
            )
            ->assertSessionHasErrors('email');

        $this->assertSame($originalPassword, $user->fresh()->password);
    }

    public function test_token_cannot_reset_another_users_password(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $originalPassword = $other->password;

        $token = Password::broker('users')->createToken($owner);

        $this->from(route('password.request'))
            ->post(
                route('password.update'),
                $this->resetData($other, $token)
            )
            ->assertSessionHasErrors('email');

        $this->assertSame($originalPassword, $other->fresh()->password);
        $this->assertTrue(
            Password::broker('users')->tokenExists($owner, $token)
        );
    }

    public function test_password_requires_length_and_matching_confirmation(): void
    {
        $user = User::factory()->create();
        $originalPassword = $user->password;
        $token = Password::broker('users')->createToken($user);

        foreach ([
            ['short', 'short'],
            ['new-secret123', 'different-secret123'],
        ] as [$password, $confirmation]) {
            $data = $this->resetData($user, $token);
            $data['password'] = $password;
            $data['password_confirmation'] = $confirmation;

            $this->from(route('password.request'))
                ->post(route('password.update'), $data)
                ->assertSessionHasErrors('password')
                ->assertSessionMissing('_old_input.password')
                ->assertSessionMissing('_old_input.password_confirmation');
        }

        $this->assertSame($originalPassword, $user->fresh()->password);
        $this->assertTrue(
            Password::broker('users')->tokenExists($user, $token)
        );
    }

    public function test_social_account_can_create_a_local_password(): void
    {
        $user = User::factory()->create([
            'password' => null,
        ]);

        $user->socialAccounts()->create([
            'provider' => 'google',
            'provider_user_id' => 'google-reset-test',
        ]);

        $token = Password::broker('users')->createToken($user);

        $this->post(
            route('password.update'),
            $this->resetData($user, $token)
        )
            ->assertRedirect(route('login'))
            ->assertSessionHasNoErrors();

        $this->assertTrue(
            Hash::check('new-secret123', $user->fresh()->password)
        );

        $this->assertDatabaseCount('users', 1);

        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'google-reset-test',
        ]);
    }

    public function test_blocked_user_cannot_use_an_existing_token(): void
    {
        $user = User::factory()->create();
        $originalPassword = $user->password;
        $token = Password::broker('users')->createToken($user);

        $user->is_blocked = true;
        $user->save();

        $this->from(route('password.request'))
            ->post(
                route('password.update'),
                $this->resetData($user, $token)
            )
            ->assertSessionHasErrors('email');

        $this->assertSame($originalPassword, $user->fresh()->password);
        $this->assertGuest();
    }
}
