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
        // Alias para proteger rutas por rol: ->middleware('rol:admin') o 'rol:admin,barbero'
        $middleware->alias(['rol' => \App\Http\Middleware\RolMiddleware::class]);
        // Cabeceras de seguridad en todas las respuestas web
        $middleware->appendToGroup('web', \App\Http\Middleware\CabecerasSeguridad::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
