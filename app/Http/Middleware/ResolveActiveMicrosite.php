<?php

namespace App\Http\Middleware;

use App\Microsites\MicrositeContentResolver;
use App\Models\Sitio;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Activa el contenido editable para la petición actual.
 *
 * Se aplica al grupo de rutas del módulo pasándole su clave, p. ej.
 * ResolveActiveMicrosite::class.':casadelpueblo'. Busca la fila del sitio (si
 * existe) y prepara el resolutor, de modo que las directivas @ms* de los blades
 * devuelvan lo guardado en el panel con respaldo a los valores del blade.
 *
 * Si la fila no existe todavía, se activa igual con null: el resolutor cae a los
 * valores por defecto y la página se pinta entera. El CMS no puede tumbar el
 * front.
 */
class ResolveActiveMicrosite
{
    public function handle(Request $request, Closure $next, string $clave): Response
    {
        $sitio = Sitio::query()->where('clave', $clave)->first();

        // Las rutas de vista previa muestran el BORRADOR; el sitio público
        // estable muestra la versión publicada.
        $vistaPrevia = $request->is('vista-previa') || $request->is('vista-previa/*');

        app(MicrositeContentResolver::class)->activate($clave, $sitio, $vistaPrevia);

        return $next($request);
    }
}
