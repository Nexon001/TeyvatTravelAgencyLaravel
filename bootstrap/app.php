<?php

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [SecurityHeaders::class]);

        // The booking confirmation button is protected by its signed address instead: nobody can build that
        // address without the secret key, and it avoids a "page expired" error when the email is opened later.
        $middleware->validateCsrfTokens(except: ['book/confirm/*']);

        // Behind a load balancer or Cloudflare, set TRUSTED_PROXIES in .env (a comma-separated list of IPs, or "*").
        // Without it every visitor looks like the proxy, so the per-IP rate limits would treat everyone as one person.
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // A changed, incomplete or expired booking link gets a readable page instead of a bare "403".
        $exceptions->render(function (InvalidSignatureException $e, Request $request) {
            if ($request->routeIs('booking.confirm', 'booking.confirm.store')) {
                return response()->view('booking-confirm', ['state' => 'invalid', 'booking' => null, 'nationName' => '', 'confirmUrl' => null], 403);
            }
        });
    })->create();
