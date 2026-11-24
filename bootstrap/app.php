<?php

use App\Http\Middleware\ContentSecurityPolicy;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

// Un `git pull` basta para que la configuración nueva surta efecto, aunque en
// el servidor alguien hubiera corrido `config:cache` alguna vez.
(require __DIR__.'/cache-vigente.php')(dirname(__DIR__));

// Un `git clone` nuevo llega sin storage/framework/views ni storage/logs.
(require __DIR__.'/carpetas-de-escritura.php')(dirname(__DIR__));

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        // Las rutas del SITIO no están aquí: las declara el módulo desde su
        // propio proveedor (modules/casadelpueblo/routes/web.php). Aquí solo viven
        // las que no son de plantilla: publicaciones, formularios y los archivos
        // del módulo.
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // La cabecera de seguridad va en TODA respuesta HTML, incluido el panel:
        // es justo donde vive la sesión que vale la pena proteger.
        $middleware->append(ContentSecurityPolicy::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
