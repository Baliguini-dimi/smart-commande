<?php

use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\EnsureRestaurantExists;
use App\Http\Middleware\EnsureStaff;
use App\Http\Middleware\EnsureTwoFactor;
use App\Http\Middleware\ProtectDemo;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'staff' => EnsureStaff::class,
            'two-factor' => EnsureTwoFactor::class,
            'restaurant' => EnsureRestaurantExists::class,
        ]);

        $middleware->append(SecurityHeaders::class);
        // A new password closes the other devices, a blocked account closes everywhere.
        $middleware->authenticateSessions();
        $middleware->web(append: [EnsureActiveAccount::class, ProtectDemo::class]);

        // Called by the servers of Paystack, without our CSRF token. The signature is checked instead.
        $middleware->validateCsrfTokens(except: [
            'paystack/webhook',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
