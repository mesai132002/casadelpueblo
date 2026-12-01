<?php

use App\Http\Controllers\AtajoController;
use App\Http\Controllers\DescargaController;
use App\Http\Controllers\MedioController;
use App\Http\Controllers\ModuleAssetController;
use App\Http\Controllers\PublicacionController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SolicitudController;
use App\Http\Controllers\VerificacionGoogleController;
use App\Http\Middleware\ResolveActiveMicrosite;
use CasaDelPueblo\Sitio\Providers\SitioServiceProvider;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas centrales
|--------------------------------------------------------------------------
|
| Aquí SOLO va lo que no es plantilla. La portada la declara el módulo desde
| su propio proveedor (modules/casadelpueblo/routes/web.php).
|
| TODAS LAS QUE PINTAN CONTENIDO LLEVAN `ResolveActiveMicrosite`: sin él, las
| directivas @ms* devuelven el valor de fábrica y se olvidan de lo guardado en
| el panel, SIN NINGÚN ERROR (lección del otro sitio de este servidor).
|
| El interruptor de obra también manda aquí: con el sitio cerrado, las
| noticias y el aviso redirigen a la raíz, donde vive el aviso de obra.
|
*/
$enConstruccion = (bool) config('sitio.en_construccion', true);
$resolutor = ResolveActiveMicrosite::class.':'.SitioServiceProvider::CLAVE;

// Archivos públicos del módulo: la hoja de estilo, los scripts y las imágenes.
// Un año de caché, seguro porque module_asset() versiona la dirección.
Route::get('/module-assets/{modulo}/{ruta}', [ModuleAssetController::class, 'show'])
    ->where('ruta', '.*')
    ->middleware('throttle:assets')
    ->name('module-assets');

/*
 * Las imágenes y los PDF subidos en el panel: viven en la tabla `archivos`
 * (disco `public`, App\Archivos\DiscoEnLaBase) y se sirven desde aquí. La
 * dirección la escribe Storage::url() con la subcarpeta de APP_URL delante.
 * Fuera del interruptor de obra: el aviso de obra también puede llevar imagen.
 */
Route::get('/media/{ruta}', MedioController::class)
    ->where('ruta', '.*')
    ->middleware('throttle:assets')
    ->name('media');

Route::middleware(['throttle:publico', $resolutor])
    ->group(function () use ($enConstruccion): void {
        if ($enConstruccion) {
            // Se registran igual —con su nombre— para que route('noticias.show')
            // siga existiendo en las plantillas: cerrar el sitio no lo tumba.
            Route::redirect('/noticias', '/', 302)->name('noticias.index');
            Route::redirect('/noticias/{slug}', '/', 302)->name('noticias.show');
            Route::redirect('/aviso-de-privacidad', '/', 302)->name('aviso-de-privacidad');
        } else {
            // Noticias y actividades: el listado y la ficha de cada una.
            Route::get('/noticias', [PublicacionController::class, 'index'])->name('noticias.index');
            Route::get('/noticias/{slug}', [PublicacionController::class, 'show'])->name('noticias.show');

            Route::get('/aviso-de-privacidad', [SolicitudController::class, 'aviso'])->name('aviso-de-privacidad');
        }
    });

// El mapa del sitio para Google. Con el sitio cerrado, solo la portada.
Route::get('/sitemap.xml', SitemapController::class)
    ->middleware('throttle:publico')
    ->name('sitemap');

/*
 * El «Archivo HTML» de Google Search Console: /google1234abcd.html. El nombre
 * se escribe en el panel (General · Google y redes); no existe ningún archivo.
 * Fuera del interruptor de obra: Google tiene que poder verificar el sitio
 * aunque esté cerrado.
 */
Route::get('/{archivo}', VerificacionGoogleController::class)
    ->where('archivo', 'google[0-9a-f]{6,40}\.html')
    ->middleware(['throttle:publico', $resolutor])
    ->name('google.verificacion');

/*
 * Panel → Descargar datos: entrega el .zip y lo borra. Dirección firmada
 * relativa; el rol se comprueba dentro (DescargaController).
 */
Route::get('/descargas/servidor/{archivo}', [DescargaController::class, 'servidor'])
    ->middleware('signed:relative')
    ->name('descargas.servidor');

/*
 * El formulario «Queremos escucharte». Tope bajo de envíos por IP: cada uno
 * escribe datos personales en la base y es la puerta por la que entra el spam.
 */
Route::post('/solicitud', [SolicitudController::class, 'guardar'])
    ->middleware(['throttle:formulario', $resolutor])
    ->name('solicitud.guardar');

/*
 * LOS ENLACES CORTOS de las noticias: /<atajo> → 301 → /noticias/<slug>.
 * Se escriben en el panel (la noticia → «Enlace corto»). Es la ruta de ÚLTIMO
 * RECURSO: un atajo nunca tapa una página del sitio, y una dirección que no
 * es de nadie sigue dando su 404.
 */
Route::fallback(AtajoController::class)
    ->middleware(['throttle:publico', $resolutor]);
