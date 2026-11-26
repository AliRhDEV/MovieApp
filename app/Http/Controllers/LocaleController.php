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

        // locale is not mass assignable, so a profile form can never change it by accident.
        $request->user()?->forceFill(['locale' => $validated['locale']])->save();

        return back();
    }
}
