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
    // Registers POST /broadcasting/auth and loads the channel rules.
    ->withBroadcasting(__DIR__ . '/../routes/channels.php', ['middleware' => ['web']])
    ->withMiddleware(function (Middleware $middleware) {
        // Must be the string '*': inside an array it is read as an IP and matches nothing.
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [
            \App\Http\Middleware\ResolveRestaurant::class,
            \App\Http\Middleware\HandleInertiaRequests::class,
        ]);

        // The tenant must be active before route model binding queries scoped models.
        $middleware->prependToPriorityList(
            before: \Illuminate\Routing\Middleware\SubstituteBindings::class,
            prepend: \App\Http\Middleware\ResolveRestaurant::class,
        );

        // Check the role before route model binding, so others cannot probe ids.
        $middleware->prependToPriorityList(
            before: \Illuminate\Routing\Middleware\SubstituteBindings::class,
            prepend: \App\Http\Middleware\EnsureSuperAdmin::class,
        );

        // Named middleware alias for route-level use
        $middleware->alias([
            'table.session' => \App\Http\Middleware\EnsureTableSession::class,
            'order.owner' => \App\Http\Middleware\EnsureOrderOwnership::class,
            'admin.auth' => \App\Http\Middleware\AdminAuthenticate::class,
            'superadmin' => \App\Http\Middleware\EnsureSuperAdmin::class,
            'restaurant.open' => \App\Http\Middleware\EnsureRestaurantOpen::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
