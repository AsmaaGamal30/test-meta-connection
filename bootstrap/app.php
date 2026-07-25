<?php

use App\Http\Middleware\VerifyMetaWebhookSignature;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::group([], __DIR__.'/../routes/webhooks.php');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // The app always runs behind a proxy that terminates TLS — a tunnel in
        // development, a load balancer in production — and without this every
        // generated URL comes back as http. On an https page the browser then
        // refuses those requests as mixed content, which silently breaks
        // anything the front end fetches.
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'verify.meta.signature' => VerifyMetaWebhookSignature::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
