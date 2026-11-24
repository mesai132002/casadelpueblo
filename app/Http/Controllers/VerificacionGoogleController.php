<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/**
 * EL ARCHIVO DE VERIFICACIÓN DE GOOGLE SEARCH CONSOLE (2026-10-28).
 *
 * Search Console ofrece varios métodos para demostrar que el sitio es nuestro.
 * Dos sirven sin tocar el servidor:
 *
 *   ETIQUETA HTML   <meta name="google-site-verification" …> en el <head>.
 *                   Panel → General · Google y redes → código de verificación.
 *                   La pinta layouts/app.
 *   ARCHIVO HTML    google1234abcd.html en la raíz del sitio, con UNA línea:
 *                   «google-site-verification: google1234abcd.html».
 *                   Panel → General · Google y redes → nombre del archivo.
 *                   Lo sirve ESTE controlador.
 *
 * POR QUÉ NO SE SUBE EL ARCHIVO A public/: la carpeta GoogleSearchConsole/ no
 * va a git (pedido del 2026-10-27), y en el servidor solo se hace `git pull` +
 * importar el .sql. Guardado en el panel, el «archivo» existe en cuanto se
 * publica, en las dos máquinas, y viaja con el contenido.
 *
 * Responde 404 a cualquier otro google….html: el sitio no confirma nada que no
 * esté escrito en el panel. La ruta (routes/web.php) solo deja llegar nombres
 * con la forma de Google.
 *
 * GOOGLE VUELVE A COMPROBARLO DE VEZ EN CUANDO: si el campo se vacía (o una
 * importación del .sql lo pisa porque solo se escribió en el panel del
 * servidor), la propiedad deja de estar verificada. Por eso se escribe en la
 * laptop y viaja con el .sql.
 */
class VerificacionGoogleController extends Controller
{
    public function __invoke(string $archivo): Response
    {
        $guardado = self::nombreGuardado();

        abort_if($guardado === '' || ! hash_equals($guardado, $archivo), 404);

        return response('google-site-verification: '.$archivo, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    /**
     * El nombre escrito en el panel, limpio. Vale pegar el nombre
     * («google1234abcd.html»), la línea de dentro del archivo
     * («google-site-verification: google1234abcd.html») o la dirección entera:
     * se queda con el nombre.
     */
    public static function nombreGuardado(): string
    {
        $valor = trim(microsite_plain('general.seo.google_archivo', ''));

        return preg_match('/(google[0-9a-f]{6,40}\.html)/i', $valor, $coincide) === 1
            ? strtolower($coincide[1])
            : '';
    }
}
