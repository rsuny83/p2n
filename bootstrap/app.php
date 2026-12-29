<?php

use App\Http\Middleware\ApplyBrandSettings;
use App\Http\Middleware\EnsureAccountIsOpen;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Http\Middleware\EnsureProfileIsApproved;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Stripe\Exception\ApiErrorException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SecurityHeaders::class,
            ApplyBrandSettings::class,
            EnsureAccountIsOpen::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        // Stripe signs its messages instead.
        $middleware->validateCsrfTokens(except: ['stripe/webhook']);

        $middleware->alias([
            'verified' => EnsureEmailIsVerified::class,
            'role' => RoleMiddleware::class,
            'approved' => EnsureProfileIsApproved::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // A mail server that does not answer should not end in an error page.
        $exceptions->render(fn (TransportExceptionInterface $exception) => back()->withInput()->withErrors([
            'email' => 'We could not send the email just now. Please try again in a few minutes.',
        ]));

        // Stripe itself gets the error, so that it sends its message again later.
        $exceptions->render(fn (ApiErrorException $exception, Request $request) => $request->routeIs('stripe.webhook') ? null : back()->withErrors([
            'payment' => 'We could not reach our payment provider. Nothing was changed. Please try again in a few minutes.',
        ]));
    })->create();
