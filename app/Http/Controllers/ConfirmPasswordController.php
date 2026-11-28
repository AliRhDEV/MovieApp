<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConfirmPasswordController extends Controller
{
    public function create(): View
    {
        return view('auth.confirm-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'string', 'current_password:web'],
        ]);

        $request->session()->passwordConfirmed();

        // A POST export cannot be resumed with redirect()->intended() (which sends a GET).
        $request->session()->forget('url.intended');

        return redirect()->route('profile.edit')
            ->with('status', __('Password confirmed. Click Download my data again to save your ZIP.'));
    }
}
