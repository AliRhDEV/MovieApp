<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/** S3-34: optional two-factor login with an authenticator app, required for admins. */
class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private function member(array $attributes = []): User
    {
        return User::factory()->create(array_merge(['password' => 'secret-pass-123'], $attributes));
    }

    /** A member with two-factor already confirmed; returns the secret. */
    private function withTwoFactor(User $user, array $codes = ['aaaaa-bbbbb', 'ccccc-ddddd']): string
    {
        $secret = app(Google2FA::class)->generateSecretKey(32);
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $codes,
            'two_factor_confirmed_at' => now(),
        ])->save();

        return $secret;
    }

    private function codeFor(string $secret): string
    {
        return app(Google2FA::class)->getCurrentOtp($secret);
    }

    private function passwordStep(User $user, bool $remember = false)
    {
        return $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'secret-pass-123',
            'remember' => $remember ? '1' : null,
        ]);
    }

    public function test_enabling_shows_a_qr_code_and_confirming_turns_it_on_with_eight_codes(): void
    {
        $user = $this->member();

        $this->actingAs($user)
            ->post(route('two-factor.enable'), ['two_factor_password' => 'secret-pass-123'])
            ->assertRedirect(route('profile.edit').'#two-factor');

        $user->refresh();
        $this->assertNotNull($user->two_factor_secret);
        $this->assertFalse($user->hasTwoFactorEnabled(), 'Not active before a code is confirmed.');

        $this->actingAs($user)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('<svg', false)
            ->assertSee($user->two_factor_secret);

        $response = $this->actingAs($user)
            ->post(route('two-factor.confirm'), ['code' => $this->codeFor($user->two_factor_secret)])
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertTrue($user->hasTwoFactorEnabled());
        $codes = $response->getSession()->get('two_factor_recovery_codes');
        $this->assertCount(8, $codes);
        $this->assertSame($codes, $user->two_factor_recovery_codes);

        // BR-1: stored encrypted, not as plain text.
        $raw = DB::table('users')->where('id', $user->id)->first();
        $this->assertStringNotContainsString($user->two_factor_secret, $raw->two_factor_secret);
        $this->assertStringNotContainsString($codes[0], $raw->two_factor_recovery_codes);
    }

    public function test_the_otpauth_link_names_the_app_and_the_member(): void
    {
        $user = $this->member(['email' => 'demo@example.test']);
        $url = app(TwoFactorService::class)->otpauthUrl($user, 'JBSWY3DPEHPK3PXP');

        $this->assertStringStartsWith('otpauth://totp/MovieApplication:demo%40example.test?secret=JBSWY3DPEHPK3PXP&issuer=MovieApplication', $url);
    }

    public function test_a_wrong_code_does_not_turn_it_on_and_enabling_needs_the_password(): void
    {
        $user = $this->member();

        $this->actingAs($user)
            ->post(route('two-factor.enable'), ['two_factor_password' => 'wrong'])
            ->assertSessionHasErrors('two_factor_password');
        $this->assertNull($user->fresh()->two_factor_secret);

        $this->actingAs($user)->post(route('two-factor.enable'), ['two_factor_password' => 'secret-pass-123']);
        $this->actingAs($user)
            ->post(route('two-factor.confirm'), ['code' => '000000'])
            ->assertSessionHasErrors('code');
        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());
    }

    public function test_login_waits_for_the_code_and_a_code_cannot_be_used_twice(): void
    {
        $user = $this->member();
        $secret = $this->withTwoFactor($user);

        $this->passwordStep($user)->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();
        $this->get(route('two-factor.challenge'))->assertOk()->assertSee('autocomplete="one-time-code"', false);

        $code = $this->codeFor($secret);
        $this->post(route('two-factor.verify'), ['code' => $code])->assertRedirect(route('movies.index'));
        $this->assertAuthenticatedAs($user);

        // BR-2: the same code is refused at the next login.
        $this->post(route('logout'));
        $this->passwordStep($user);
        $this->post(route('two-factor.verify'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_a_recovery_code_works_once(): void
    {
        $user = $this->member();
        $this->withTwoFactor($user, ['aaaaa-bbbbb', 'ccccc-ddddd']);

        $this->passwordStep($user);
        $this->post(route('two-factor.verify'), ['recovery_code' => 'AAAAA-BBBBB'])->assertRedirect(route('movies.index'));
        $this->assertAuthenticatedAs($user);
        $this->assertSame(['ccccc-ddddd'], $user->fresh()->two_factor_recovery_codes);

        $this->post(route('logout'));
        $this->passwordStep($user);
        $this->post(route('two-factor.verify'), ['recovery_code' => 'aaaaa-bbbbb'])->assertSessionHasErrors('recovery_code');
        $this->assertGuest();
    }

    public function test_the_sixth_wrong_code_in_a_minute_is_refused_with_429(): void
    {
        $user = $this->member();
        $this->withTwoFactor($user);
        $this->passwordStep($user);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('two-factor.verify'), ['code' => '000000'])->assertSessionHasErrors('code');
        }

        $this->post(route('two-factor.verify'), ['code' => '000000'])->assertStatus(429);
    }

    public function test_the_challenge_needs_a_recent_password_step(): void
    {
        $this->get(route('two-factor.challenge'))->assertRedirect(route('login'));

        $user = $this->member();
        $secret = $this->withTwoFactor($user);
        $this->passwordStep($user);

        $this->travel(11)->minutes();
        $this->post(route('two-factor.verify'), ['code' => $this->codeFor($secret)])->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_members_without_two_factor_log_in_as_before_and_remember_me_sets_the_long_cookie(): void
    {
        $user = $this->member();

        $response = $this->passwordStep($user, remember: true)->assertRedirect(route('movies.index'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->remember_token);
        $response->assertCookie(auth()->guard()->getRecallerName());
    }

    public function test_disabling_and_new_recovery_codes_need_the_password(): void
    {
        $user = $this->member();
        $this->withTwoFactor($user);

        $this->actingAs($user)->post(route('two-factor.recovery'), ['two_factor_password' => 'wrong'])
            ->assertSessionHasErrors('two_factor_password');

        $response = $this->actingAs($user)->post(route('two-factor.recovery'), ['two_factor_password' => 'secret-pass-123']);
        $codes = $response->getSession()->get('two_factor_recovery_codes');
        $this->assertCount(8, $codes);
        $this->assertNotContains('aaaaa-bbbbb', $user->fresh()->two_factor_recovery_codes);

        $this->actingAs($user)->delete(route('two-factor.disable'), ['two_factor_password' => 'wrong'])
            ->assertSessionHasErrors('two_factor_password');
        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());

        $this->actingAs($user)->delete(route('two-factor.disable'), ['two_factor_password' => 'secret-pass-123']);
        $user->refresh();
        $this->assertFalse($user->hasTwoFactorEnabled());
        $this->assertNull($user->two_factor_secret);
    }

    public function test_admins_without_two_factor_are_sent_to_the_setup(): void
    {
        config(['security.admin_two_factor' => true]);

        $admin = $this->member();
        $admin->role()->associate(Role::firstOrCreate(['name' => 'admin']));
        $admin->save();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('profile.edit').'#two-factor')
            ->assertSessionHasErrors(['two_factor' => 'Administrators must enable two-factor login.']);

        $this->withTwoFactor($admin);
        $this->actingAs($admin->fresh())->get(route('admin.dashboard'))->assertOk();
    }

    public function test_a_blocked_member_never_reaches_the_code_step(): void
    {
        $user = $this->member(['is_blocked' => true]);
        $this->withTwoFactor($user);

        $this->passwordStep($user)->assertSessionHasErrors('email');
        $this->get(route('two-factor.challenge'))->assertRedirect(route('login'));
    }
}
