<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Language switcher (S3-31 FR-3): remembers the choice for guests and members. */
class LocaleController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in(array_keys(config('localization.locales')))],
        ]);

        $request->session()->put('locale', $validated['locale']);

        if ($request->user()) {
            // locale is not mass assignable, so a profile form can never change it by accident.
            $request->user()->forceFill(['locale' => $validated['locale']])->save();
        } else {
            // Picked on the login page: RememberLocaleOnLogin saves it to the account at sign-in.
            $request->session()->put('locale_picked_as_guest', true);
        }

        return back();
    }
}
