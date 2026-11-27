<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Login;

/**
 * Keeps the interface language across sign-in (S3-31):
 * - a new account (email, Google or GitHub) keeps the language the visitor was already using;
 * - a language picked with the switcher on the login page replaces the saved one.
 * Otherwise the member's saved language wins (SetLocale reads users.locale first).
 */
class RememberLocaleOnLogin
{
    public function handle(Login $event): void
    {
        $user = $event->user;

        if (! $user instanceof User) {
            return;
        }

        if ($user->wasRecentlyCreated) {
            $locale = app()->getLocale();
        } elseif (session()->pull('locale_picked_as_guest', false)) {
            $locale = session('locale');
        } else {
            return;
        }

        if (is_string($locale)
            && array_key_exists($locale, config('localization.locales'))
            && $user->locale !== $locale) {
            $user->forceFill(['locale' => $locale])->save();
        }
    }
}
