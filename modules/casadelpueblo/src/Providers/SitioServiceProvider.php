<?php

namespace CasaDelPueblo\Sitio\Providers;

use App\Http\Middleware\ResolveActiveMicrosite;
use App\Microsites\MicrositeRegistry;
use CasaDelPueblo\Sitio\Cms\ContentSchema;
use CasaDelPueblo\Sitio\View\DatosDelSitio;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/**
 * Módulo «casadelpueblo» — el sitio público de La Casa del Pueblo.
 *
 * Vive bajo modules/ con sus vistas, su CSS, su JS y su manifiesto de campos,
 * y el motor de contenido (app/Microsites) lo atiende sin saber nada de él.
 * El proveedor hace tres cosas y ninguna es lógica de negocio.
 */
class SitioServiceProvider extends ServiceProvider
{
    /** Clave del sitio. Coincide con la columna `clave` de su fila en `sitios`. */
    public const CLAVE = 'casadelpueblo';

    public function boot(): void
    {
        // 1. Las vistas se piden como sitio::inicio, sitio::partials.carrusel…
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'sitio');

        //    Y lo que todas las páginas necesitan (menú, WhatsApp, contacto,
        //    «Hoy»…): View\DatosDelSitio, una vez por página.
        View::composer(DatosDelSitio::VISTAS, DatosDelSitio::class);

        // 2. Registro en el motor de contenido: qué campos son editables y cómo
        //    se llega a la vista previa de cada pestaña del panel.
        $this->app->make(MicrositeRegistry::class)->register(
            self::CLAVE,
            'La Casa del Pueblo',
            ContentSchema::class,
            // Pestaña del panel => dirección de vista previa FIRMADA y TEMPORAL
            // (12 horas): el borrador no es público.
            static function (string $page): string {
                // Casi todo vive en la portada (es un sitio de una página).
                $ruta = match ($page) {
                    'noticias' => 'sitio.preview.noticias',
                    'privacidad' => 'sitio.preview.privacidad',
                    default => 'sitio.preview.inicio',
                };

                if (! Route::has($ruta)) {
                    $ruta = 'sitio.preview.inicio';
                }

                return URL::temporarySignedRoute($ruta, now()->addHours(12));
            },
            // Prefijos público y de vista previa: MicrositePreviewMode reescribe
            // los enlaces internos para navegar sin salir de la vista previa.
            ['public' => '', 'preview' => 'vista-previa'],
        );

        // 3. Las rutas del sitio, con su limitador y el middleware que enciende
        //    el resolutor de contenido para la petición.
        Route::middleware(['web', 'throttle:publico', ResolveActiveMicrosite::class.':'.self::CLAVE])
            ->group(__DIR__.'/../../routes/web.php');
    }
}
