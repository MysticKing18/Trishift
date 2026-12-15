<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([__DIR__.'/../app/Console/Commands'])
    ->withMiddleware(function (Middleware $middleware): void {
        // Vercel terminates HTTPS before forwarding requests to the container.
        // Trust forwarded headers only when the app is running on Vercel.
        if (getenv('VERCEL') !== false || isset($_SERVER['VERCEL']) || isset($_ENV['VERCEL'])) {
            $middleware->trustProxies(at: '*');
        }

        $middleware->web(append: [\App\Http\Middleware\SecurityHeaders::class]);
        $middleware->alias(['role' => \App\Http\Middleware\RequireRole::class]);
        $middleware->redirectUsersTo(fn (\Illuminate\Http\Request $request) =>
            $request->user()?->role === 'driver' ? route('user.dashboard') : route('admin.dashboard')
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
