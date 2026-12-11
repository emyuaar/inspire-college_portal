<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: [
            'stripe/webhook',
        ]);
        $middleware->redirectGuestsTo(fn () => route('portal.login'));
        // Learner portal activity log (logins are recorded in AuthController), 11 Dec 2026.
        $middleware->web(append: [\App\Http\Middleware\RecordLearnerActivity::class]);
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
            'installment.access' => \App\Http\Middleware\CheckInstallmentAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
