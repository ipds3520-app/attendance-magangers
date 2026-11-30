<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Middleware\EnsureUserIsAdmin;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request) {

            if ($request->is('intern/*')) {
                return route('intern.login');
            }

            if ($request->is('admin/*')) {
                return route('intern.login');
            }

            return '/';

        });

        $middleware->redirectUsersTo(function (Request $request) {

            if (Auth::guard('intern')->check()) {
                return route('intern.dashboard');
            }

            if (Auth::guard('web')->check()) {
                return route('admin.dashboard');
            }

            return '/';

        });

    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
