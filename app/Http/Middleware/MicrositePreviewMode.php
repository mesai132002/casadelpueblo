<?php

namespace App\Http\Middleware;

use App\Microsites\MicrositeContentResolver;
use App\Microsites\MicrositeRegistry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Marca la petición como vista previa e inyecta, en la página ya renderizada, el
 * puente que la sincroniza con el editor del panel.
 *
 * Solo se aplica al grupo de rutas de vista previa, así que el sitio público
 * nunca lleva este código. El puente —resaltar elementos y enviar o recibir la
 * selección— habla con el editor por BroadcastChannel, porque las dos pestañas
 * son del mismo origen.
 */
class MicrositePreviewMode
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $tipo = (string) $response->headers->get('Content-Type');

        // Solo en respuestas HTML completas.
        if (! str_contains($tipo, 'text/html') && $tipo !== '') {
            return $response;
        }

        $contenido = $response->getContent();

        if (! is_string($contenido) || ! str_contains($contenido, '</body>')) {
            return $response;
        }

        $clave = app(MicrositeContentResolver::class)->claveActiva() ?? '';

        $enlaces = app(MicrositeRegistry::class)->previewLinks($clave);

        if ($enlaces !== null && isset($enlaces['preview'])) {
            $contenido = $this->reescribeEnlaces($contenido, trim($enlaces['preview'], '/'));
        }

        $puente = view('microsites.preview-bridge', ['clave' => $clave])->render();

        $response->setContent(str_replace('</body>', $puente.'</body>', $contenido));

        return $response;
    }

    /**
     * Manda los enlaces internos del sitio a la propia vista previa, para poder
     * navegar entre páginas sin salir de ella. El acceso sin firma lo concede la
     * marca de sesión que dejó MicrositePreviewGate al entrar.
     *
     * SE REESCRIBE PÁGINA POR PÁGINA, y no sustituyendo el origen a secas, por un
     * motivo concreto de este proyecto: el sitio monta en la RAÍZ del dominio,
     * así que "todo lo que empiece por el origen" incluiría la hoja de estilo
     * (/module-assets/…) y los archivos subidos (/storage/…). Reescritos, esos
     * devolverían 404 y la vista previa se vería sin diseño y sin imágenes.
     *
     * Así que la lista se saca del propio enrutador, y SE SACA DE LAS RUTAS DE
     * VISTA PREVIA, no de las públicas. La diferencia importa: la vista previa
     * es la lista corta —lo que de verdad se puede enseñar dentro de ella—,
     * mientras que «lo público» incluye direcciones que no tienen equivalente
     * aquí. Recorriéndolas al revés, cada dirección de vista previa dice por sí
     * sola cuál es la pública que sustituye, y páginas como /publicaciones o
     * /productos, que viven en las rutas centrales y no empiezan por `sitio.`,
     * entran solas en cuanto se les añade su ruta de vista previa.
     */
    private function reescribeEnlaces(string $contenido, string $prefijo): string
    {
        $origen = rtrim(url('/'), '/');
        $paginas = [];

        foreach (app('router')->getRoutes() as $ruta) {
            $nombre = (string) $ruta->getName();

            if (! str_starts_with($nombre, 'sitio.preview.')) {
                continue;
            }

            // Con parámetros no se puede: /publicaciones/{slug} no tiene una
            // dirección concreta que sustituir en el HTML.
            if (str_contains($ruta->uri(), '{')) {
                continue;
            }

            // 'vista-previa/eventos' → 'eventos'; 'vista-previa' → ''.
            $uri = trim($ruta->uri(), '/');
            $uri = ltrim(substr($uri, strlen($prefijo)), '/');

            $paginas[$origen.'/'.$uri] = $origen.'/'.$prefijo.($uri === '' ? '' : '/'.$uri);
        }

        // Las claves más largas primero: si no, "/" pisaría a "/ecosistema".
        uksort($paginas, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        foreach ($paginas as $publica => $previa) {
            $publica = rtrim($publica, '/');
            $previa = rtrim($previa, '/');

            $contenido = str_replace(
                ['href="'.$publica.'"', 'href="'.$publica.'/"'],
                ['href="'.$previa.'"', 'href="'.$previa.'"'],
                $contenido,
            );
        }

        return $contenido;
    }
}
