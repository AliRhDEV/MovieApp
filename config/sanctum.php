<?php

use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Laravel\Sanctum\Http\Middleware\AuthenticateSession;
use Laravel\Sanctum\Sanctum;

/*
 * Public REST API v1 (S4-06). The API is used only with personal access tokens
 * («Authorization: Bearer ...»), never with the browser session.
 */
return [

    // Domains whose browser requests may use the session cookie. Not used: the API
    // routes do not enable stateful (SPA) authentication.
    'stateful' => explode(',', env('SANCTUM_STATEFUL_DOMAINS', sprintf(
        '%s%s',
        'localhost,localhost:3000,127.0.0.1,127.0.0.1:8000,::1',
        Sanctum::currentApplicationUrlWithPort(),
    ))),

    // No session guard: a request to /api/v1 is signed in only by its token.
    'guard' => [],

    // Tokens stay valid until the member revokes them or deletes the account.
    'expiration' => null,

    // A recognisable prefix so leaked tokens are easy to spot in logs and secret scanners.
    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', 'movieapp_'),

    'middleware' => [
        'authenticate_session' => AuthenticateSession::class,
        'encrypt_cookies' => EncryptCookies::class,
        'validate_csrf_token' => ValidateCsrfToken::class,
    ],

];
