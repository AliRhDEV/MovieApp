<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\SocialAccount;
use App\Models\User;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class GitHubAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('github')
            ->scopes(['user:email'])
            ->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->has('error')) {
            return redirect()->route('login')->withErrors([
                'email' => __('GitHub sign-in was cancelled. Please try again.'),
            ]);
        }

        try {
            $githubUser = Socialite::driver('github')->user();
        } catch (InvalidStateException $exception) {
            return redirect()->route('login')->withErrors([
                'email' => __('Your sign-in session expired. Please try again.'),
            ]);
        } catch (GuzzleException $exception) {
            return redirect()->route('login')->withErrors([
                'email' => __('GitHub sign-in is unavailable. Please try again.'),
            ]);
        }

        $githubId = (string) $githubUser->getId();

        if (
            $githubId === ''
            || strlen($githubId) > 255
            || ! $githubUser->token
        ) {
            return redirect()->route('login')->withErrors([
                'email' => __('GitHub did not return a valid account.'),
            ]);
        }

        try {
            $response = Http::withToken($githubUser->token)
                ->accept('application/vnd.github+json')
                ->withHeaders([
                    'User-Agent' => 'MovieApplication',
                ])
                ->connectTimeout(5)
                ->timeout(15)
                ->get('https://api.github.com/user/emails', [
                    'per_page' => 100,
                ]);
        } catch (ConnectionException $exception) {
            return redirect()->route('login')->withErrors([
                'email' => __('GitHub email verification is unavailable. Please try again.'),
            ]);
        }

        if (! $response->successful() || ! is_array($response->json())) {
            return redirect()->route('login')->withErrors([
                'email' => __('Your GitHub email could not be verified. Please try again.'),
            ]);
        }

        $primaryEmail = collect($response->json())->first(
            fn ($entry) => is_array($entry)
                && ($entry['primary'] ?? false) === true
                && ($entry['verified'] ?? false) === true
        );

        $email = $primaryEmail['email'] ?? null;

        if (
            ! is_string($email)
            || strlen($email) > 255
            || ! filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            return redirect()->route('login')->withErrors([
                'email' => __('Please verify your primary email address on GitHub before signing in.'),
            ]);
        }

        try {
            $user = DB::transaction(function () use (
                $githubUser,
                $githubId,
                $email
            ) {
                $account = SocialAccount::query()
                    ->where('provider', 'github')
                    ->where('provider_user_id', $githubId)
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
                            $githubUser->getName()
                                ?: $githubUser->getNickname()
                                ?: 'Movie fan',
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
                    $existingGitHubAccount = $user->socialAccounts()
                        ->where('provider', 'github')
                        ->first();

                    if ($existingGitHubAccount) {
                        throw ValidationException::withMessages([
                            'email' => __('This account is already linked to a different GitHub account.'),
                        ]);
                    }

                    $user->socialAccounts()->create([
                        'provider' => 'github',
                        'provider_user_id' => $githubId,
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
