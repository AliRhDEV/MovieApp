<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function requestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        Password::broker('users')->sendResetLink([
            'email' => $validated['email'],
            'is_blocked' => false,
        ]);

        return redirect()
            ->route('password.request')
            ->with(
                'status',
                __('If an eligible account exists for that email, a password reset link has been sent.')
            );
    }

    public function resetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => [
                'required',
                'string',
                'confirmed',
                PasswordRule::min(8),
            ],
        ]);

        $status = Password::broker('users')->reset(
            [
                'email' => $validated['email'],
                'token' => $validated['token'],
                'password' => $validated['password'],
                'password_confirmation' => $request->input(
                    'password_confirmation'
                ),
                'is_blocked' => false,
            ],
            function (User $user, string $password): void {
                $user->password = $password;
                $user->remember_token = Str::random(60);
                $user->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return redirect()
                ->back()
                ->withErrors([
                    'email' => __('This reset link is invalid or has expired. Please request a new one.'),
                ])
                ->withInput($request->only('email'));
        }

        // Keep the language this device was using (S3-31).
        $locale = app()->getLocale();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('locale', $locale);

        return redirect()
            ->route('login')
            ->with(
                'status',
                __('Your password has been reset. You can now log in with your new password.')
            );
    }
}
