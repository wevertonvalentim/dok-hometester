<?php

declare(strict_types=1);

use App\Http\Middleware\RejectLargeBody;
use App\Http\Middleware\RateLimitApiRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(prepend: [
            RateLimitApiRequests::class,
            RejectLargeBody::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Handled at controller level with explicit JSON responses.
    })
    ->create();
