<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn (Request $request) => route($request->is('pos', 'pos/*') ? 'pos.login' : 'login'));
        $middleware->redirectUsersTo(fn (Request $request) => route($request->user()?->role === 'pos' ? 'pos.home' : 'home'));
    })
    ->withExceptions()
    ->create();
