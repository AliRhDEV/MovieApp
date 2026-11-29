<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** A blocked member's API tokens stop working at once (S4-06 BR-2). */
class EnsureApiUserIsNotBlocked
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->is_blocked) {
            return response()->json([
                'message' => __('Your account has been blocked. Please contact an administrator.'),
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
