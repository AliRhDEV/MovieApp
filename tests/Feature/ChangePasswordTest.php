<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ChangePasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_change_password(): void
    {
        $this->put('/profile/password', [])
            ->assertRedirect(route('login'));
    }

    public function test_user_can_change_password_and_remain_signed_in(): void
    {
        $user = User::factory()->create();
        $oldRememberToken = $user->remember_token;

        $this->actingAs($user)
            ->put('/profile/password', [
                'current_password' => 'password',
                'password' => 'new-secret123',
                'password_confirmation' => 'new-secret123',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Your password has been changed.');

        $user->refresh();

        $this->assertTrue(Hash::check('new-secret123', $user->password));
        $this->assertFalse(Hash::check('password', $user->password));
        $this->assertNotSame('new-secret123', $user->password);
        $this->assertNotSame($oldRememberToken, $user->remember_token);
        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $user = User::factory()->create();
        $originalPassword = $user->password;

        $this->actingAs($user)
            ->from('/profile/edit')
            ->put('/profile/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-secret123',
                'password_confirmation' => 'new-secret123',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('current_password')
            ->assertSessionMissing('_old_input.current_password')
            ->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.password_confirmation');

        $this->assertSame($originalPassword, $user->fresh()->password);
    }

    public function test_password_confirmation_must_match(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put('/profile/password', [
                'current_password' => 'password',
                'password' => 'new-secret123',
                'password_confirmation' => 'different-secret123',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_short_password_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put('/profile/password', [
                'current_password' => 'password',
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_new_password_must_differ_from_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put('/profile/password', [
                'current_password' => 'password',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_password_fields_are_required(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put('/profile/password', [])
            ->assertSessionHasErrors(['current_password', 'password']);
    }

    public function test_social_only_account_cannot_bypass_current_password(): void
    {
        $user = User::factory()->create([
            'password' => null,
        ]);

        $user->socialAccounts()->create([
            'provider' => 'google',
            'provider_user_id' => 'google-password-test',
        ]);

        $this->actingAs($user)
            ->put('/profile/password', [
                'current_password' => '',
                'password' => 'new-secret123',
                'password_confirmation' => 'new-secret123',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertNull($user->fresh()->password);
    }

    public function test_social_only_account_does_not_see_password_form(): void
    {
        $user = User::factory()->create([
            'password' => null,
        ]);

        $this->actingAs($user)
            ->get('/profile/edit')
            ->assertOk()
            ->assertSee('Your account uses Google or GitHub sign-in.')
            ->assertDontSee('name="current_password"', false);
    }

    public function test_submitted_user_id_cannot_change_another_users_password(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $otherPassword = $other->password;

        $this->actingAs($user)
            ->put('/profile/password', [
                'user_id' => $other->id,
                'id' => $other->id,
                'current_password' => 'password',
                'password' => 'new-secret123',
                'password_confirmation' => 'new-secret123',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(
            Hash::check('new-secret123', $user->fresh()->password)
        );

        $this->assertSame($otherPassword, $other->fresh()->password);
    }

    public function test_blocked_user_cannot_change_password(): void
    {
        $user = User::factory()->create();
        $originalPassword = $user->password;

        $user->is_blocked = true;
        $user->save();

        $this->actingAs($user)
            ->put('/profile/password', [
                'current_password' => 'password',
                'password' => 'new-secret123',
                'password_confirmation' => 'new-secret123',
            ])
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertSame($originalPassword, $user->fresh()->password);
    }

    public function test_new_password_works_at_next_login_and_old_password_fails(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put('/profile/password', [
                'current_password' => 'password',
                'password' => 'new-secret123',
                'password_confirmation' => 'new-secret123',
            ])
            ->assertSessionHasNoErrors();

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();

        Auth::forgetGuards();

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'new-secret123',
        ])->assertRedirect(route('movies.index'));

        $this->assertAuthenticatedAs($user);
    }
}
