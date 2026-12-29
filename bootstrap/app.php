<?php

use App\Http\Middleware\GuardForms;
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
        $middleware->preventRequestForgery(except: ['razorpay/webhook', 'delivery-updates']);
        $middleware->alias(['guard.forms' => GuardForms::class]);
        /* blocked addresses and bots are turned away before they count against the rate limits */
        $middleware->prependToPriorityList(before: ThrottleRequests::class, prepend: GuardForms::class);
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('admin', 'admin/*', 'clear-cache', 'route-cache', 'config-cache', 'view-clear')
            ? route('admin.login')
            : route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->is('admin', 'admin/*')
            ? route('admin.dashboard')
            : route('account.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
