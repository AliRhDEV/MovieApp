<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Second login step (S3-34 FR-2). AuthController@login checked the password and stored login.id in the
 * session without logging the member in; this page asks for a code from the app or a recovery code.
 */
class TwoFactorChallengeController extends Controller
{
    /** The password step stays valid for 10 minutes. */
    private const PENDING_SECONDS = 600;

    public function __construct(private TwoFactorService $twoFactor) {}

    public function show(Request $request): View|RedirectResponse
    {
        if ($this->pendingUser($request) === null) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if ($user === null) {
            return redirect()->route('login')
                ->withErrors(['email' => __('Your login took too long. Please log in again.')]);
        }

        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:10'],
            'recovery_code' => ['nullable', 'string', 'max:30'],
        ]);

        $code = trim((string) ($validated['code'] ?? ''));
        $recoveryCode = trim((string) ($validated['recovery_code'] ?? ''));

        $valid = $code !== ''
            ? $this->twoFactor->verifyCode($user, $code)
            : $recoveryCode !== '' && $this->twoFactor->useRecoveryCode($user, $recoveryCode);

        if (! $valid) {
            throw ValidationException::withMessages([
                ($code === '' && $recoveryCode !== '' ? 'recovery_code' : 'code') => __('This code is not valid. Check the time on your phone and try again.'),
            ]);
        }

        $remember = (bool) $request->session()->get('login.remember', false);
        $request->session()->forget(['login.id', 'login.remember', 'login.at']);

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        return redirect()->route($user->isAdmin() ? 'admin.dashboard' : 'movies.index');
    }

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('login.id');
        $at = (int) $request->session()->get('login.at', 0);

        if ($id === null || now()->timestamp - $at > self::PENDING_SECONDS) {
            $request->session()->forget(['login.id', 'login.remember', 'login.at']);

            return null;
        }

        $user = User::find($id);

        return $user !== null && $user->hasTwoFactorEnabled() && ! $user->is_blocked ? $user : null;
    }
}
