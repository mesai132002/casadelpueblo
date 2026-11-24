<?php

namespace CasaDelPueblo\Sitio\Http\Controllers;

use App\Models\Diapositiva;
use App\Models\Publicacion;
use App\Models\Solicitud;
use CasaDelPueblo\Sitio\Data\Catalogo;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

/**
 * Las páginas del módulo. Controlador delgado: junta lo que la vista necesita
 * de la base y nada más. Los TEXTOS los pone la vista con las directivas @ms*.
 */
class SitioController extends Controller
{
    public function construccion(): View
    {
        return view('sitio::construccion');
    }

    /**
     * La portada: el sitio entero, en una página.
     *
     *   diapositivas   el carrusel (panel → Carrusel). Sin ninguna activa, la
     *                  banda no se pinta: el diseño queda como el boceto.
     *   noticias       las últimas publicadas (panel → Noticias y actividades).
     *   localidades    panel → Datos de la Casa → Localidades.
     */
    public function inicio(): View
    {
        return view('sitio::inicio', [
            'diapositivas' => self::seguro(fn () => Diapositiva::query()->visibles()->get(), 'diapositivas'),
            'noticias' => self::seguro(fn () => Publicacion::query()
                ->publicadas()
                ->latest('publicada_en')
                ->latest('id')
                ->limit((int) config('sitio.noticias_en_portada', 3))
                ->get(), 'publicaciones'),
            'hayMasNoticias' => (bool) self::seguro(fn () => Publicacion::query()->publicadas()->count(), 'publicaciones', 0)
                > (int) config('sitio.noticias_en_portada', 3),
            'localidades' => microsite_lista('datos.localidades', Catalogo::localidadesDeFabrica()),
            'filasDeContacto' => Catalogo::filasDeContacto(),
            'temas' => Solicitud::TEMAS,
        ]);
    }

    /**
     * Una consulta que NO puede tumbar la portada: con una base sin migrar (o a
     * medio importar en el servidor) la sección se queda vacía en vez de dar
     * un error 500. La página sigue entera con sus textos de fábrica.
     */
    private static function seguro(callable $consulta, string $tabla, mixed $siFalla = null): mixed
    {
        try {
            if (! Schema::hasTable($tabla)) {
                return $siFalla ?? new Collection;
            }

            return $consulta();
        } catch (Throwable) {
            return $siFalla ?? new Collection;
        }
    }
}
