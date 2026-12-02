<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\SocialAccount;
use App\Models\User;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')
            ->with(['prompt' => 'select_account'])
            ->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->has('error')) {
            return redirect()->route('login')->withErrors([
                'email' => __('Google sign-in was cancelled. Please try again.'),
            ]);
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException $exception) {
            return redirect()->route('login')->withErrors([
                'email' => __('Your sign-in session expired. Please try again.'),
            ]);
        } catch (GuzzleException $exception) {
            return redirect()->route('login')->withErrors([
                'email' => __('Google sign-in is unavailable. Please try again.'),
            ]);
        }

        $googleId = (string) $googleUser->getId();
        $email = $googleUser->getEmail();
        $raw = $googleUser->getRaw();

        $emailVerified = filter_var(
            $raw['verified_email'] ?? $raw['email_verified'] ?? false,
            FILTER_VALIDATE_BOOLEAN
        );

        if (
            $googleId === ''
            || strlen($googleId) > 255
            || ! is_string($email)
            || strlen($email) > 255
            || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || ! $emailVerified
        ) {
            return redirect()->route('login')->withErrors([
                'email' => __('Google must provide a valid, verified email address.'),
            ]);
        }

        try {
            $user = DB::transaction(function () use (
                $googleUser,
                $googleId,
                $email
            ) {
                $account = SocialAccount::query()
                    ->where('provider', 'google')
                    ->where('provider_user_id', $googleId)
                    ->first();

                if ($account) {
                    $user = $account->user;
                } else {
                    $user = User::query()
                        ->where('email', $email)
                        ->lockForUpdate()
                        ->first();
                }

                if ($user?->is_blocked) {
                    throw ValidationException::withMessages([
                        'email' => __('Your account has been blocked. Please contact an administrator.'),
                    ]);
                }

                if (! $user) {
                    $user = new User([
                        'name' => mb_substr(
                            $googleUser->getName() ?: 'Movie fan',
                            0,
                            255
                        ),
                        'email' => $email,
                        'password' => null,
                    ]);

                    $user->role()->associate(
                        Role::firstOrCreate(['name' => 'user'])
                    );

                    $user->email_verified_at = now();
                    $user->terms_accepted_at = now();
                    $user->save();
                }

                if (! $account) {
                    $existingGoogleAccount = $user->socialAccounts()
                        ->where('provider', 'google')
                        ->first();

                    if ($existingGoogleAccount) {
                        throw ValidationException::withMessages([
                            'email' => __('This account is already linked to a different Google account.'),
                        ]);
                    }

                    $user->socialAccounts()->create([
                        'provider' => 'google',
                        'provider_user_id' => $googleId,
                    ]);
                }

                return $user;
            });
        } catch (QueryException $exception) {
            return redirect()->route('login')->withErrors([
                'email' => __('Your account could not be linked. Please try signing in again.'),
            ]);
        }

        Auth::guard('web')->login($user);

        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        return redirect()->route(
            $user->isAdmin()
                ? 'admin.dashboard'
                : 'movies.index'
        );
    }
}
