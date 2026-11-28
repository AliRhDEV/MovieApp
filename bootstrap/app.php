<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsNotBlocked;
use App\Http\Middleware\RequireAdminTwoFactor;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        if (getenv('WEBSITE_INSTANCE_ID') !== false) {
            $middleware->trustProxies(
                at: '*',
                headers: Request::HEADER_X_FORWARDED_FOR
                    | Request::HEADER_X_FORWARDED_PORT
                    | Request::HEADER_X_FORWARDED_PROTO,
            );
        }

        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'admin.two-factor' => RequireAdminTwoFactor::class,
        ]);

        $middleware->web(append: [
            SetLocale::class,
            EnsureUserIsNotBlocked::class,
            SecurityHeaders::class,
        ]);

        // Redirect for password confirmation before counting an actual export.
        $middleware->prependToPriorityList(ThrottleRequests::class, RequirePassword::class);

        $middleware->redirectGuestsTo(
            fn () => route('login')
        );

        $middleware->redirectUsersTo(
            fn (Request $request) => route(
                $request->user()->isAdmin()
                    ? 'admin.dashboard'
                    : 'movies.index'
            )
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->create();
