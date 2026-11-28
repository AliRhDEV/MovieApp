<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Standard security headers on every web response (S3-34 FR-5).
 * Inline <script> tags must carry nonce="{{ Vite::cspNonce() }}" (BR-3). Inline event handlers such as
 * onclick="…" are blocked, so pages use data-confirm with public/js/confirm.js instead.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();

        $response = $next($request);

        $headers = [
            'Content-Security-Policy' => self::policy($nonce),
            'X-Frame-Options' => 'DENY',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
        ];

        // Production only (Azure, HTTPS): browsers remember it for a year, so never on localhost.
        if (app()->environment('production')) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000';
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }

    public static function policy(string $nonce): string
    {
        $hosts = fn (string $type) => implode(' ', config('security.csp.'.$type, []));

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'",
            // The views use style="" attributes, which a nonce cannot cover, so styles keep 'unsafe-inline'.
            "style-src 'self' 'unsafe-inline' ".$hosts('style'),
            "font-src 'self' ".$hosts('font'),
            "img-src 'self' data: ".$hosts('img'),
            'frame-src '.$hosts('frame'),
            "connect-src 'self'",
            "manifest-src 'self'",
            "worker-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }
}
