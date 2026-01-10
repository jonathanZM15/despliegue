<?php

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
        $middleware->alias([
            'user.session' => \App\Http\Middleware\UserSessionMiddleware::class,
            'permiso' => \App\Http\Middleware\VerificarPermiso::class,
            'menu' => \App\Http\Middleware\VerificarMenu::class,
            'admin' => \App\Http\Middleware\VerificarAdmin::class,
            'soporte' => \App\Http\Middleware\VerificarSoporte::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
