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
 * EL LABORATORIO DE DISEÑO — página de trabajo, NO del sitio (con la puerta
 * cerrada: solo con sesión del panel).
 *
 * Enseña la portada con otro diseño (mismos colores y mismos textos, otras
 * letras y otra organización), sección por sección y con varias propuestas
 * para cada una, para elegir antes de tocar la portada de verdad.
 *
 * AISLADO DEL SITIO:
 *   · SOLO CON SESIÓN DEL PANEL (SitioController::laboratorio): sin sesión,
 *     al login de /admin y de vuelta aquí. Ningún visitante la ve.
 *   · Fuera del interruptor de obra a propósito: se puede revisar con el sitio
 *     cerrado al público.
 *   · Su propia hoja y su propio guion (laboratorio.css / laboratorio.js); NO
 *     carga casadelpueblo.css, y el sitio no carga los suyos.
 *   · No declara textos editables (lee los de la portada por su clave) y su
 *     formulario no envía nada.
 *   · noindex, y no está en el menú del sitio ni en el sitemap.
 *
 * Se llega desde el panel: menú → «Laboratorio de diseño» (AdminPanelProvider).
 *
 * BORRARLO EL DÍA QUE SOBRE: esta línea, SitioController::laboratorio(), la
 * vista laboratorio.blade.php y su carpeta laboratorio/, laboratorio.css,
 * laboratorio.js, la entrada del panel y tests/Feature/LaboratorioTest.php.
 */
Route::get('/experimentar-diseno', [SitioController::class, 'laboratorio'])->name('sitio.laboratorio');

/*
 * LA MUESTRA DEL NUEVO DISEÑO: la portada entera con lo elegido en el
 * laboratorio, a todo el ancho (como se verá de verdad). La misma puerta y el
 * mismo aislamiento que el laboratorio; se borra con él (más su vista
 * laboratorio-muestra.blade.php y SitioController::muestra()).
 */
Route::get('/experimentar-diseno/muestra', [SitioController::class, 'muestra'])->name('sitio.laboratorio.muestra');
// Y las noticias con el nuevo diseño: el listado y la ficha de una.
Route::get('/experimentar-diseno/muestra/noticias', [SitioController::class, 'muestraNoticias'])->name('sitio.laboratorio.muestra.noticias');
Route::get('/experimentar-diseno/muestra/noticias/{slug}', [SitioController::class, 'muestraNoticia'])
    ->where('slug', '[a-z0-9-]+')
    ->name('sitio.laboratorio.muestra.noticia');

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
