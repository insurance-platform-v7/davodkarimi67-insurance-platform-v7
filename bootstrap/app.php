<?php

use App\Http\Middleware\PermissionMiddleware;
use App\Http\Middleware\RequestContextMiddleware;
use App\Http\Middleware\SecurityHeadersMiddleware;
use App\Http\Middleware\SessionTimeoutMiddleware;
use App\Http\Middleware\TenantMiddleware;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Sentry\Laravel\Integration;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withEvents(false)
    ->withMiddleware(function (Middleware $middleware) {

        // Enable Laravel Sanctum stateful API middleware.
        $middleware->statefulApi();

        // Configure guest redirection.
        $middleware->redirectGuestsTo(function ($request) {
            if ($request->is('api/*')) {
                return null;
            }

            return route('login');
        });

        // Register global security headers middleware.
        $middleware->append(SecurityHeadersMiddleware::class);

        // Register application middleware aliases.
        $middleware->alias([
            'tenant' => TenantMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'session.timeout' => SessionTimeoutMiddleware::class,
        ]);

        // Register request context middleware.
        $middleware->append(RequestContextMiddleware::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {

        // Configure Sentry exception handling.
        if (class_exists(Integration::class)) {
            Integration::handles($exceptions);
        }

        // Render API exceptions as JSON.
        $exceptions->shouldRenderJsonWhen(function ($request, $exception) {
            return $request->is('api/*') || $request->expectsJson();
        });

        // Handle unauthenticated API requests.
        $exceptions->render(function (
            AuthenticationException $exception,
            $request
        ) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => 'Unauthenticated.',
                ], 401);
            }

            return null;
        });
    })
    ->withSchedule(function (\Illuminate\Console\Scheduling\Schedule $schedule) {
        $schedule->command('backup:clean')->daily();
        $schedule->command('backup:run')->daily()->at('02:00');
        $schedule->command('backup:monitor')->daily()->at('08:00');
    })
    ->create();