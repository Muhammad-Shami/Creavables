<?php

use App\Http\Middleware\AdminAuth;
use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\CustomerMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        $middleware->alias([
            'admin' => AdminAuth::class,
            'auth.admin' => AdminMiddleware::class,
            'auth.customer' => CustomerMiddleware::class,
            'phone.verified' => \App\Http\Middleware\EnsurePhoneIsVerified::class,
        ]);

        // Exclude Safepay webhook from CSRF verification
        $middleware->validateCsrfTokens(except: [
            'payments/safepay/webhook',
        ]);

        // Customer verification middleware
        $middleware->web(
            append: [
                \App\Http\Middleware\EnsureCustomerIsVerified::class,
            ]
        );

        $middleware->redirectGuestsTo(function (Request $request) {
            return $request->is('admin*')
                ? route('admin.login')
                : route('login');
        });

        $middleware->redirectUsersTo(function (Request $request) {
            /** @var \App\Models\User|null $user */
            $user = Auth::user();

            return $user?->isAdmin()
                ? route('admin.dashboard')
                : route('my-account');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->create();
