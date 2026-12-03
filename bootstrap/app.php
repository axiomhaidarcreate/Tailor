<?php

use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\CheckSubscriptionStatus;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\SetActiveTenant;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SetLocale::class,
        ]);

        $middleware->api(append: [
            SetLocale::class,
        ]);

        $middleware->alias([
            'tenant'       => SetActiveTenant::class,
            'subscription' => CheckSubscriptionStatus::class,
            'permission'   => CheckPermission::class,
            'super_admin'  => EnsureSuperAdmin::class,
            'locale'       => SetLocale::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
