<?php

namespace App\Http\Controllers;

use App\Archivos\DiscoEnLaBase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * SIRVE /media/{ruta}: un archivo del disco `public`, que vive en la tabla
 * `archivos` (App\Archivos\DiscoEnLaBase, 2026-11-30).
 *
 * La dirección la escribe Storage::url() con el principio de APP_URL
 * (config/filesystems.php), así que funciona igual en la raíz de un dominio
 * que en una subcarpeta (/carpeta/casadelpueblo/media/…).
 *
 *   · Primero lee solo el tipo, el peso y la fecha: si el navegador ya lo tiene
 *     (ETag), contesta 304 sin sacar los bytes de la base.
 *   · Se guarda un día en el navegador; un archivo nuevo casi siempre trae
 *     otra ruta (el panel le pone nombre nuevo) y, si no, la ETag lo nota.
 *   · Un SVG o un PDF se abren aislados (sandbox, sin guiones): lo subido en
 *     el panel no puede ejecutar nada con la sesión de quien lo mira.
 */
class MedioController extends Controller
{
    public function __invoke(Request $peticion, string $ruta): Response
    {
        $ruta = trim(str_replace('\\', '/', $ruta), '/');

        abort_if($ruta === '' || str_contains($ruta, '..'), 404);

        $datos = DB::table(DiscoEnLaBase::TABLA)->where('ruta', $ruta)->first(['tipo', 'peso', 'updated_at']);

        abort_if($datos === null, 404);

        $etiqueta = '"'.sha1($ruta.'|'.$datos->peso.'|'.$datos->updated_at).'"';
        $cabeceras = [
            'Content-Type' => (string) $datos->tipo,
            'Cache-Control' => 'public, max-age=86400',
            'ETag' => $etiqueta,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'; sandbox",
            'Content-Disposition' => 'inline; filename="'.addcslashes(basename($ruta), '"\\').'"',
        ];

        if (trim((string) $peticion->headers->get('If-None-Match')) === $etiqueta) {
            return response('', 304, $cabeceras);
        }

        $contenido = (string) base64_decode((string) DB::table(DiscoEnLaBase::TABLA)->where('ruta', $ruta)->value('contenido'));

        return response($contenido, 200, $cabeceras + ['Content-Length' => (string) strlen($contenido)]);
    }
}
