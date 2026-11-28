<?php

namespace App\Http\Controllers;

use App\Support\Theme;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/** Light / dark / system theme for members (S3-32 FR-2). Guests keep their choice in the browser only. */
class ThemeController extends Controller
{
    public function update(Request $request): RedirectResponse|Response
    {
        $validated = $request->validate([
            'theme' => ['required', 'string', Rule::in(Theme::VALUES)],
        ]);

        // theme is not mass assignable, so a profile form can never change it by accident.
        $request->user()->forceFill(['theme' => $validated['theme']])->save();

        // theme.js saves in the background; without JavaScript the form posts and comes back.
        return $request->expectsJson() ? response()->noContent() : back();
    }
}
