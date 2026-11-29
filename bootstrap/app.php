<?php

use App\Http\Middleware\EnsureApiUserIsNotBlocked;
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
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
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
            // Public API (S4-06): token abilities and blocked members.
            'abilities' => CheckAbilities::class,
            'api.not-blocked' => EnsureApiUserIsNotBlocked::class,
        ]);

        $middleware->web(append: [
            SetLocale::class,
            EnsureUserIsNotBlocked::class,
            SecurityHeaders::class,
        ]);

        // Redirect for password confirmation before counting an actual export.
        $middleware->prependToPriorityList(ThrottleRequests::class, RequirePassword::class);

        // API clients get a JSON 401 instead of a redirect to the login page (S4-06 FR-5).
        $middleware->redirectGuestsTo(
            fn (Request $request) => $request->is('api/*') ? null : route('login')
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
        // Public API (S4-06 FR-5): every error under /api is JSON { message, errors? },
        // whatever the Accept header says.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );

        // An unknown route, movie, review or item: one neutral message that does not
        // name the internal model or table.
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => __('Not found.')], 404);
            }
        });
    })
    ->create();
