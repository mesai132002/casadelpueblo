<?php

namespace App\Http\Controllers;

use App\Models\Publicacion;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;

/**
 * /sitemap.xml — la lista de direcciones que se le da a Google (Search
 * Console). La portada, el listado de noticias, el aviso de privacidad y cada
 * noticia publicada. Con el sitio cerrado («en construcción»), solo la portada.
 */
class SitemapController extends Controller
{
    /** @var array<string, string> dirección => prioridad */
    private const PAGINAS = [
        '/' => '1.0',
        '/noticias' => '0.8',
        '/aviso-de-privacidad' => '0.2',
    ];

    public function __invoke(): Response
    {
        $entradas = [];

        if ((bool) config('sitio.en_construccion', true)) {
            $entradas[] = ['loc' => url('/'), 'priority' => '1.0', 'lastmod' => null];
        } else {
            foreach (self::PAGINAS as $ruta => $prioridad) {
                $entradas[] = ['loc' => url($ruta), 'priority' => $prioridad, 'lastmod' => null];
            }

            if (Schema::hasTable('publicaciones')) {
                foreach (Publicacion::query()->publicadas()->get(['slug', 'updated_at']) as $ficha) {
                    $entradas[] = [
                        'loc' => url('/noticias/'.$ficha->slug),
                        'priority' => '0.6',
                        'lastmod' => $ficha->updated_at?->toDateString(),
                    ];
                }
            }
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($entradas as $entrada) {
            $xml .= '  <url><loc>'.e($entrada['loc']).'</loc>'
                .($entrada['lastmod'] ? '<lastmod>'.$entrada['lastmod'].'</lastmod>' : '')
                .'<priority>'.$entrada['priority'].'</priority></url>'."\n";
        }

        $xml .= '</urlset>'."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
