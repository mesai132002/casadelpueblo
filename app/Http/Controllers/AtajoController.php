<?php

namespace App\Http\Controllers;

use App\Models\Publicacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * LOS ENLACES CORTOS: /<atajo>  →  301  →  /noticias/<slug>
 *
 * El atajo se escribe en el panel (la noticia → «Enlace corto») y funciona en
 * cuanto la noticia está publicada, también en el servidor, sin desplegar
 * nada. Es la ruta de último recurso (fallback): nunca tapa una página del
 * sitio. Lo que no es el atajo de una ficha VISIBLE sigue siendo un 404.
 */
class AtajoController extends Controller
{
    /**
     * Las fichas que pueden tener enlace corto. Una lista para que mañana se
     * añada otra clase de ficha sin tocar la lógica (CamposDeFicha::atajo()
     * comprueba que el atajo sea único entre todas).
     *
     * @var array<int, class-string>
     */
    public const MODELOS = [
        Publicacion::class,
    ];

    public function __invoke(Request $peticion): RedirectResponse
    {
        $atajo = trim($peticion->path(), '/');

        // Un solo tramo, y con la forma que admite el panel.
        abort_unless(preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $atajo) === 1, 404);

        foreach (self::MODELOS as $modelo) {
            $ficha = $modelo::visibles()->where('atajo', $atajo)->first();

            if ($ficha !== null) {
                return redirect()->to($ficha->urlDeFicha(), 301);
            }
        }

        abort(404);
    }
}
