<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Admins must turn on two-factor login before they can use /admin pages (S3-34 FR-4). */
class RequireAdminTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (config('security.admin_two_factor') && $user?->isAdmin() && ! $user->hasTwoFactorEnabled()) {
            return redirect()
                ->to(route('profile.edit').'#two-factor')
                ->withErrors(['two_factor' => __('Administrators must enable two-factor login.')]);
        }

        return $next($request);
    }
}
