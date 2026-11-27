<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsNotBlocked
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->is_blocked) {
            // SetLocale runs before this middleware, so the message below is in the member's language (S3-31).
            $locale = app()->getLocale();

            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->put('locale', $locale);

            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => __('Your account has been blocked. Please contact an administrator.'),
                ]);
        }

        return $next($request);
    }
}
