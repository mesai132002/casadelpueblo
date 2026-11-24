<?php

namespace App\Http\Middleware;

use App\Microsites\MicrositeContentResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Portero de las rutas de vista previa. SUSTITUYE a 'signed', no lo acompaña.
 *
 * La PRIMERA entrada tiene que llegar por una URL firmada —la que genera el
 * panel, temporal—. Al validarla, la sesión queda autorizada durante 12 horas. A
 * partir de ahí, los enlaces internos de la propia vista previa (reescritos por
 * MicrositePreviewMode y por tanto SIN firma) se permiten gracias a esa marca,
 * de modo que se puede navegar entre páginas sin salir de la vista previa.
 *
 * Con 'signed' encima, el segundo clic daría 403: es el error que este portero
 * viene a evitar.
 *
 * Seguridad: equivale a 'signed' —hace falta un enlace firmado válido para
 * entrar— pero la autorización queda ligada a la sesión y acotada en el tiempo.
 */
class MicrositePreviewGate
{
    /** Vigencia de la autorización de sesión, igual que la de la URL firmada. */
    private const HORAS = 12;

    public function handle(Request $request, Closure $next): Response
    {
        $clave = app(MicrositeContentResolver::class)->claveActiva() ?? 'default';
        $claveDeSesion = 'vista_previa_ok.'.$clave;

        // Entrada legítima por enlace firmado: recuérdala.
        if ($request->hasValidSignature()) {
            $request->session()->put($claveDeSesion, now()->addHours(self::HORAS)->timestamp);

            return $next($request);
        }

        // Navegación interna posterior: permitida si la sesión sigue vigente.
        $caduca = $request->session()->get($claveDeSesion);

        if (is_int($caduca) && $caduca >= now()->timestamp) {
            return $next($request);
        }

        abort(403, 'Esta vista previa caducó. Ábrela otra vez desde el panel.');
    }
}
