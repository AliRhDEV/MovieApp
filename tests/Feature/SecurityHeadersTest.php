<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** S3-34 FR-5: security headers on every web response. */
class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_send_the_security_headers(): void
    {
        $response = $this->get(route('login'))->assertOk();

        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->assertHeader('Content-Security-Policy');

        // Not outside production: browsers would remember HTTPS-only for a year.
        $response->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_the_policy_allows_what_the_app_loads_and_nothing_else(): void
    {
        $csp = $this->get(route('login'))->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString('https://fonts.googleapis.com', $csp);
        $this->assertStringContainsString('https://fonts.gstatic.com', $csp);
        $this->assertStringContainsString('https://image.tmdb.org', $csp);
        // AC-7: trailers are YouTube embeds.
        $this->assertMatchesRegularExpression('/frame-src [^;]*https:\/\/www\.youtube-nocookie\.com/', $csp);
        // Scripts: this site and the page's own nonce only, never 'unsafe-inline'.
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-[A-Za-z0-9]+'(;|$)/", $csp);
    }

    public function test_the_inline_script_carries_the_nonce_from_the_header(): void
    {
        $response = $this->get(route('login'));
        preg_match("/'nonce-([A-Za-z0-9]+)'/", $response->headers->get('Content-Security-Policy'), $match);

        $this->assertNotEmpty($match);
        $response->assertSee('<script nonce="'.$match[1].'">', false);

        // A new nonce on every request.
        $this->assertStringNotContainsString($match[1], $this->get(route('login'))->headers->get('Content-Security-Policy'));
    }

    public function test_production_also_sends_strict_transport_security(): void
    {
        $this->app['env'] = 'production';

        $this->get(route('login'))->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }
}
