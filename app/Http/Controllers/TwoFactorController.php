<?php

namespace App\Http\Controllers;

use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Turn two-factor login on and off from the account page (S3-34 FR-1, FR-3). */
class TwoFactorController extends Controller
{
    public function __construct(private TwoFactorService $twoFactor) {}

    /** Step 1: create a secret. Nothing is asked at login until the member confirms a code. */
    public function enable(Request $request): RedirectResponse
    {
        $this->confirmPassword($request);
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            return $this->backToSettings()->with('status', __('Two-factor login is already on.'));
        }

        $user->forceFill([
            'two_factor_secret' => $this->twoFactor->generateSecret(),
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return $this->backToSettings()->with('status', __('Scan the QR code with your authenticator app, then enter the 6-digit code.'));
    }

    /** Step 2: a valid code turns it on and shows the recovery codes once. */
    public function confirm(Request $request): RedirectResponse
    {
        $validated = $request->validate(['code' => ['required', 'string', 'max:10']]);
        $user = $request->user();

        if ($user->two_factor_secret === null || $user->hasTwoFactorEnabled()) {
            return $this->backToSettings();
        }

        if (! $this->twoFactor->verifyCode($user, $validated['code'])) {
            throw ValidationException::withMessages(['code' => __('This code is not valid. Check the time on your phone and try again.')]);
        }

        $codes = $this->twoFactor->newRecoveryCodes();
        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => $codes,
        ])->save();

        return $this->backToSettings()
            ->with('status', __('Two-factor login is on.'))
            ->with('two_factor_recovery_codes', $codes);
    }

    public function disable(Request $request): RedirectResponse
    {
        $this->confirmPassword($request);
        $user = $request->user();

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
        $this->twoFactor->forgetLastCode($user);

        return $this->backToSettings()->with('status', __('Two-factor login is off.'));
    }

    public function regenerateRecoveryCodes(Request $request): RedirectResponse
    {
        $this->confirmPassword($request);
        $user = $request->user();

        if (! $user->hasTwoFactorEnabled()) {
            return $this->backToSettings();
        }

        $codes = $this->twoFactor->newRecoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => $codes])->save();

        return $this->backToSettings()
            ->with('status', __('New recovery codes were created. The old ones no longer work.'))
            ->with('two_factor_recovery_codes', $codes);
    }

    /** Changing two-factor settings needs the current password (FR-3). */
    private function confirmPassword(Request $request): void
    {
        if ($request->user()->password === null) {
            throw ValidationException::withMessages([
                'two_factor_password' => __('Your account uses Google or GitHub sign-in. Log out and use Forgot password to create a local password.'),
            ]);
        }

        $request->validate([
            'two_factor_password' => ['required', 'string', 'current_password:web'],
        ]);
    }

    private function backToSettings(): RedirectResponse
    {
        return redirect()->to(route('profile.edit').'#two-factor');
    }
}
