<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RestrictToAdminIps;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'admin.ip' => RestrictToAdminIps::class,
            'role' => EnsureUserHasRole::class, // e.g. role:admin or role:picker,admin
        ]);

        // Laravel runs auth early. Check the IP before it, so anyone off the allowed network gets
        // a 404 instead of being sent to log in, which would show the admin page exists.
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: RestrictToAdminIps::class);

        // There's no home page at /: logged-in visitors sent away from login or sign-up go to the shop.
        $middleware->redirectUsersTo(fn () => route('products.index'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
