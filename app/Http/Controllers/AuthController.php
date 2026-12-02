<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:users,email',
            ],
            'password' => [
                'required',
                'confirmed',
                Password::min(8),
            ],
        ]);

        $user = new User($validated);

        $user->role()->associate(
            Role::firstOrCreate(['name' => 'user'])
        );

        $user->forceFill(['terms_accepted_at' => now()])->save();

        Auth::login($user);

        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        return redirect()->route('movies.index');
    }

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');
        $provider = Auth::getProvider();
        $user = $provider->retrieveByCredentials($credentials);

        if (! $user || ! $provider->validateCredentials($user, $credentials)) {
            throw ValidationException::withMessages([
                'email' => __('These credentials do not match our records.'),
            ]);
        }

        if ($user->is_blocked) {
            throw ValidationException::withMessages([
                'email' => __('Your account has been blocked. Please contact an administrator.'),
            ]);
        }

        // S3-34 FR-2: the password was right, but the member is only logged in after the code step.
        if ($user->hasTwoFactorEnabled()) {
            $request->session()->regenerate();
            $request->session()->put([
                'login.id' => $user->id,
                'login.remember' => $remember,
                'login.at' => now()->timestamp,
            ]);

            return redirect()->route('two-factor.challenge');
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        return redirect()->route(
            $request->user()->isAdmin()
                ? 'admin.dashboard'
                : 'movies.index'
        );
    }

    public function logout(Request $request): RedirectResponse
    {
        // Keep the language this device was using, so the login page stays in it (S3-31).
        $locale = app()->getLocale();

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('locale', $locale);

        return redirect()
            ->route('login')
            ->with('status', __('You have been logged out.'));
    }
}
