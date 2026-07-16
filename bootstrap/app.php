<?php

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
            'tenant' => \App\Http\Middleware\SetTenantContext::class,
        ]);

        // Livewire's implicit route-model binding (and Laravel's SubstituteBindings)
        // run inside the 'web' group, which executes before route-level middleware
        // like 'auth'/'tenant' by default. Force 'tenant' to run right after auth
        // resolves the user and before any implicit binding queries a tenant-scoped
        // model, so CurrentTenant is always set by the time bindings resolve.
        $middleware->prependToPriorityList(
            before: \Illuminate\Routing\Middleware\SubstituteBindings::class,
            prepend: \App\Http\Middleware\SetTenantContext::class,
        );

        // The tenant app and the super-admin portal use separate guards, so a
        // guest hitting either must be bounced to that portal's own login,
        // not the tenant one (and vice versa for already-authenticated users).
        $middleware->redirectGuestsTo(
            fn ($request) => $request->is('admin*') ? route('admin.login') : route('login')
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
