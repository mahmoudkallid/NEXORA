<?php

use App\Http\Middleware\AuthPortalGuard;
use App\Http\Middleware\PortalAccess;
use App\Http\Middleware\PortalLocale;
use App\Http\Middleware\RequireTwoFactor;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [PortalLocale::class]);
        $middleware->alias([
            'auth.portal' => AuthPortalGuard::class,
            'portal.access' => PortalAccess::class,
            'two-factor.required' => RequireTwoFactor::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            return response()->json(['message' => 'يجب تسجيل الدخول أولًا.'], 401);
        });
    })->create();
