<?php

use App\Http\Controllers\PublicacionController;
use App\Http\Controllers\SolicitudController;
use App\Http\Middleware\MicrositePreviewGate;
use App\Http\Middleware\MicrositePreviewMode;
use CasaDelPueblo\Sitio\Http\Controllers\SitioController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| INTERRUPTOR DE OBRA  ←  SE CAMBIA EN EL .env DE CADA MÁQUINA
|--------------------------------------------------------------------------
|
|   SITIO_EN_CONSTRUCCION=false   el sitio completo
|   (variable ausente o true)     el público solo ve «Estamos preparando…»
|
| La vista previa del panel NO se ve afectada (va firmada): permite cargar el
| contenido mientras el público ve el aviso.
|
*/
$enConstruccion = config('sitio.en_construccion', true);

/*
|--------------------------------------------------------------------------
| Las páginas del sitio
|--------------------------------------------------------------------------
|
| Se definen UNA vez y se registran DOS: en la raíz (el sitio público) y bajo
| /vista-previa (el borrador, firmado). Misma definición, dos direcciones: así
| la vista previa del panel enseña el borrador exactamente como quedará.
|
| Es un sitio de UNA página (/) con anclas: #quienes-somos, #atencion-ciudadana,
| #gestion-comunitaria, #noticias, #contacto y #escuchanos (el formulario). Las
| noticias tienen además su listado y su ficha (rutas centrales,
| routes/web.php), y el aviso de privacidad su página.
|
*/
$rutasDelSitio = function (): void {
    Route::get('/', [SitioController::class, 'inicio'])->name('inicio');
};

// En obra, la raíz enseña el aviso. Las rutas centrales redirigen a ella.
$rutasDeObra = function (): void {
    Route::get('/', [SitioController::class, 'construccion'])->name('inicio');
};

/*
 * Lo que solo existe dentro de la vista previa: el listado de noticias y el
 * aviso de privacidad, para que la pestaña del panel que se edita salte a su
 * página. El nombre corto coincide con la clave de la pestaña del manifiesto.
 */
$rutasDeContenidoEnVistaPrevia = function (): void {
    Route::get('/noticias', [PublicacionController::class, 'index'])->name('noticias');
    Route::get('/aviso-de-privacidad', [SolicitudController::class, 'aviso'])->name('privacidad');
};

// El sitio público, en la raíz.
Route::name('sitio.')->group($enConstruccion ? $rutasDeObra : $rutasDelSitio);

/*
 * La vista previa: misma definición, dirección distinta.
 *
 *   MicrositePreviewGate   la primera entrada llega por el enlace firmado que
 *                          genera el panel (12 horas); después, una marca de
 *                          sesión deja navegar entre páginas.
 *   MicrositePreviewMode   inyecta el puente que sincroniza la vista previa con
 *                          el formulario del panel (clic en un texto → su campo).
 */
Route::prefix('vista-previa')
    ->name('sitio.preview.')
    ->middleware([MicrositePreviewGate::class, MicrositePreviewMode::class])
    ->group(function () use ($rutasDelSitio, $rutasDeContenidoEnVistaPrevia): void {
        $rutasDelSitio();
        $rutasDeContenidoEnVistaPrevia();
    });
