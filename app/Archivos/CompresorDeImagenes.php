<?php

namespace App\Archivos;

use Illuminate\Support\Facades\Log;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Image;
use Throwable;

/**
 * Reduce una imagen SIN cambiarle el formato ni el nombre.
 *
 * Hace dos cosas, en este orden:
 *
 *   1. La encoge hasta caber en un cuadro de `lado_maximo` px conservando su
 *      proporción (Fit::Max: si ya cabe, no la agranda). De aquí sale casi todo
 *      el ahorro — una foto de teléfono son 4 000 px de ancho para un hueco que
 *      en la página mide 600.
 *   2. La vuelve a codificar con la calidad de config('archivos.imagenes.calidad').
 *
 * POR QUÉ NO SE CONVIERTE TODO A WEBP, que pesaría aún menos: porque el archivo
 * conserva su NOMBRE y su extensión, y el tipo declarado tiene que seguir
 * cuadrando con ellos. Medialibrary comprueba el MIME contra la lista blanca de
 * la colección al guardar (ver Producto::registerMediaCollections()), así que un
 * archivo con datos WebP dentro de un «.jpg» se rechazaría al llegar, después
 * de que la persona ya lo hubiera subido. Cambiar de formato exige renombrar, y
 * renombrar es cosa de quien guarda, no de quien comprime.
 *
 * NUNCA LANZA. Si la imagen viene corrupta, si falta la extensión GD/Imagick o
 * si el resultado sale más pesado que el original, se deja el archivo tal como
 * llegó y se anota en el registro. Una foto sin comprimir es un problema de
 * disco; una subida que revienta es un problema de la persona que la hizo.
 */
class CompresorDeImagenes
{
    /**
     * Comprime el archivo EN SU SITIO.
     *
     * @return bool true si el archivo quedó más ligero que como llegó.
     */
    public function comprimir(string $ruta, string $mime): bool
    {
        $config = config('archivos.imagenes');

        if (! in_array($mime, $config['tipos'], true)) {
            return false;
        }

        $pesoOriginal = (int) filesize($ruta);

        if ($pesoOriginal < $config['minimo_kb'] * 1024) {
            return false;
        }

        /*
         * SUBIR EL TECHO DE MEMORIA MIENTRAS DURA ESTO, y devolverlo después.
         *
         * Redimensionar una imagen es, con diferencia, lo que más RAM gasta de
         * todo el panel (ver App\Archivos\Memoria), y el `memory_limit` general del
         * sitio está puesto para páginas normales, no para eso. Subirlo del
         * todo por este caso dejaría a cualquier otra petición con permiso para
         * comerse el servidor; subirlo aquí y bajarlo al salir acota el permiso
         * a los pocos milisegundos que dura una compresión.
         *
         * El `finally` es lo que hace que esto sea seguro: pase lo que pase
         * —excepción, salida temprana, imagen corrupta— el límite vuelve a
         * donde estaba.
         */
        $limitePrevio = Memoria::ampliar($config['memoria']);

        try {
            return $this->recodificar($ruta, $pesoOriginal, $config);
        } finally {
            Memoria::restaurar($limitePrevio);
        }
    }

    /**
     * El trabajo de verdad, ya con la memoria ampliada.
     *
     * @param  array<string, mixed>  $config
     */
    private function recodificar(string $ruta, int $pesoOriginal, array $config): bool
    {

        /*
         * ¿CABE EN MEMORIA? La explicación larga —y el fallo real que la
         * motivó— están en App\Archivos\Memoria, que es de donde salió esta
         * comprobación al aparecer un segundo sitio que abre imágenes (las
         * miniaturas del panel). Aquí basta con la consecuencia: si no cabe,
         * se guarda tal cual, porque intentarlo sería un fatal y una pantalla
         * en blanco para quien estaba subiendo la foto.
         */
        if (! Memoria::cabeLaImagen($ruta, 'comprimirla al subirla')) {
            return false;
        }

        /*
         * Se trabaja sobre una copia: si algo falla a mitad de la escritura, el
         * original sigue intacto y la subida continúa como si nada.
         *
         * OJO CON EL NOMBRE DE ESA COPIA. La primera versión le pegaba un
         * sufijo al final («foto.png.comprimiendo») y spatie/image reventaba
         * con «Unsupported format `comprimiendo`»: deduce el formato de salida
         * de la EXTENSIÓN del archivo que se le manda a guardar. La marca va
         * antes de la extensión, no después.
         */
        $temporal = Rutas::temporalJuntoA($ruta);

        try {
            Image::load($ruta)
                ->fit(Fit::Max, $config['lado_maximo'], $config['lado_maximo'])
                ->quality($config['calidad'])
                ->save($temporal);
        } catch (Throwable $e) {
            Rutas::borrar($temporal);

            Log::warning('No se pudo comprimir una imagen; se guarda tal cual.', [
                'ruta' => basename($ruta),
                'error' => $e->getMessage(),
            ]);

            return false;
        }

        // Un PNG con pocos colores, o una imagen ya optimizada, puede salir MÁS
        // pesada al recodificarla. En ese caso gana el original.
        return Rutas::sustituirSiEsMasLigero($temporal, $ruta, $pesoOriginal);
    }
}
