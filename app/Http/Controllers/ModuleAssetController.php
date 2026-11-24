<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Sirve los archivos públicos de los módulos desde /module-assets/…
 *
 * Existe porque los módulos viven fuera de public/: su CSS, su JS y sus imágenes
 * no son alcanzables por el servidor web directamente. Este controlador los
 * alcanza, comprobando antes que la ruta pedida no se escapa de la carpeta del
 * módulo.
 */
class ModuleAssetController extends Controller
{
    /**
     * Módulos que pueden servir archivos y su carpeta pública.
     *
     * Es pública porque module_asset() la necesita para localizar el archivo en
     * disco y ponerle la marca de versión a su dirección (ver el ayudante).
     *
     * @var array<string, string>
     */
    public const MODULOS = [
        'casadelpueblo' => 'modules/casadelpueblo/public',
    ];

    public function show(string $modulo, string $ruta): BinaryFileResponse|Response
    {
        if (! array_key_exists($modulo, self::MODULOS)) {
            abort(404);
        }

        $base = realpath(base_path(self::MODULOS[$modulo]));

        if ($base === false) {
            abort(404);
        }

        $archivo = realpath($base.DIRECTORY_SEPARATOR.ltrim($ruta, '/'));

        // realpath() resuelve los "..", así que esta comprobación es la que
        // impide pedir /module-assets/casadelpueblo/../../.env y llevárselo.
        if ($archivo === false || ! str_starts_with($archivo, $base.DIRECTORY_SEPARATOR)) {
            abort(404);
        }

        if (! File::isFile($archivo)) {
            abort(404);
        }

        /*
         * Un año de caché. Solo es seguro porque module_asset() le pone a las
         * hojas de estilo y a los scripts una marca de versión en la dirección:
         * si el archivo cambia, cambia la dirección, y el navegador se baja el
         * nuevo. Sin esa marca, este encabezado dejaría a la gente con la
         * versión vieja durante un año. Es la respuesta al clásico «cambié el
         * CSS y no se ve».
         */
        return response()->file($archivo, [
            'Cache-Control' => 'public, max-age=31536000',
            'Content-Type' => $this->tipo($archivo),
        ]);
    }

    private function tipo(string $archivo): string
    {
        return match (strtolower(pathinfo($archivo, PATHINFO_EXTENSION))) {
            'css' => 'text/css; charset=utf-8',
            'js' => 'application/javascript; charset=utf-8',
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'ico' => 'image/x-icon',
            'mp4' => 'video/mp4',
            'webm' => 'video/webm',
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf' => 'font/ttf',
            default => File::mimeType($archivo) ?: 'application/octet-stream',
        };
    }
}
