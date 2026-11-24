<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Añade la cabecera Content-Security-Policy a las respuestas HTML.
 *
 * La política vive en config/csp.php, no aquí: así se puede añadir un servicio
 * nuevo sin tocar código.
 *
 * Solo se pone en respuestas HTML. En un JSON, un PDF o una imagen la cabecera
 * no aporta nada —no hay documento que el navegador vaya a renderizar— y en
 * cambio engorda cada respuesta.
 *
 * DOS POLÍTICAS, NO UNA (diferencia con disfrutacms, que tiene una sola y por
 * eso arrastra 'unsafe-eval' en todo el portal). El panel lo mueven Livewire y
 * Alpine, que evalúan cadenas como JavaScript: sin 'unsafe-eval' el panel se
 * queda muerto —los botones no responden y el formulario no guarda—. El SITIO
 * PÚBLICO no lo necesita, porque su JavaScript son tres archivos propios. Así
 * que el permiso se le da al panel y solo al panel, en vez de debilitar la
 * política de las páginas que ve todo el mundo.
 */
class ContentSecurityPolicy
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! config('csp.enabled', true) || ! $this->esHtml($response) || $this->exenta($request)) {
            return $response;
        }

        $cabecera = config('csp.report_only', false)
            ? 'Content-Security-Policy-Report-Only'
            : 'Content-Security-Policy';

        // Si algo la puso antes (el servidor web), no se pisa.
        if ($response->headers->has($cabecera)) {
            return $response;
        }

        $response->headers->set($cabecera, $this->politica($request));

        return $response;
    }

    /**
     * Arma la cabecera: "directiva valor valor; …".
     */
    private function politica(Request $request): string
    {
        $directivas = (array) config('csp.directives', []);

        // Sobre la política base se aplican los añadidos del panel, si la
        // petición es suya. Se REEMPLAZA la directiva entera y no se acumula, de
        // modo que en config/csp.php se lee de un vistazo con qué política corre
        // el panel, sin tener que juntar dos listas mentalmente.
        foreach ((array) config('csp.rutas', []) as $regla) {
            if (! empty($regla['patron']) && $request->is($regla['patron'])) {
                $directivas = array_merge($directivas, (array) ($regla['directives'] ?? []));
            }
        }

        $partes = [];

        foreach ($directivas as $directiva => $origenes) {
            $origenes = array_filter((array) $origenes);

            if ($origenes === []) {
                continue;
            }

            $partes[] = $directiva.' '.implode(' ', $origenes);
        }

        return implode('; ', $partes);
    }

    private function exenta(Request $request): bool
    {
        foreach ((array) config('csp.except', []) as $prefijo) {
            if ($request->is($prefijo)) {
                return true;
            }
        }

        return false;
    }

    private function esHtml(Response $response): bool
    {
        $tipo = $response->headers->get('Content-Type', '');

        // Sin Content-Type explícito Laravel devuelve HTML, así que también entra.
        return $tipo === '' || str_contains(strtolower($tipo), 'text/html');
    }
}
