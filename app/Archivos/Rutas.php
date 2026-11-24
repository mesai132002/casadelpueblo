<?php

namespace App\Archivos;

/**
 * Las tres operaciones de disco que comparten los compresores.
 *
 * OJO AL NOMBRE: hay otra clase Rutas en este proyecto,
 * CasaDelPueblo\Sitio\Support\Rutas, que es la de la NAVEGACIÓN del sitio. No
 * tienen nada que ver. Los espacios de nombres las separan; un archivo que
 * necesitara las dos tendría que darle un alias a una.
 *
 * Están aquí y no repetidas en cada uno porque las tres tienen una trampa que
 * ya se pisó una vez, y el comentario de cada método es el registro de cuál.
 */
class Rutas
{
    /**
     * Nombre para la copia de trabajo, JUNTO al archivo original y con SU MISMA
     * EXTENSIÓN.
     *
     * Las dos cosas importan:
     *
     * · «Junto al original», y no en el temporal del sistema, para que la
     *   sustitución final sea un `rename` dentro del mismo volumen —atómico y
     *   sin copiar bytes— en vez de un movimiento entre discos.
     *
     * · «Con su misma extensión», y esto costó un rato: la primera versión
     *   pegaba el sufijo al final («foto.png.comprimiendo») y spatie/image
     *   fallaba con «Unsupported format `comprimiendo`». Deduce el formato de
     *   salida de la extensión del archivo que se le manda a guardar, así que
     *   la marca tiene que ir ANTES: «foto.comprimiendo.png».
     */
    public static function temporalJuntoA(string $ruta): string
    {
        $extension = pathinfo($ruta, PATHINFO_EXTENSION);

        return $extension === ''
            ? $ruta.'.comprimiendo'
            : substr($ruta, 0, -(strlen($extension) + 1)).'.comprimiendo.'.$extension;
    }

    /**
     * Borra un archivo si está.
     *
     * Se comprueba antes en vez de usar `@unlink`: desde PHP 8, el manejador de
     * errores de Laravel convierte el aviso en excepción AUNQUE lleve la arroba
     * (`error_reporting()` ya no devuelve 0 dentro de una expresión silenciada),
     * así que la arroba aquí no silenciaba nada y una limpieza rutinaria tiraba
     * la subida entera.
     */
    public static function borrar(string $ruta): void
    {
        if (is_file($ruta)) {
            unlink($ruta);
        }
    }

    /**
     * Deja la versión comprimida en lugar del original, PERO SOLO SI PESA MENOS.
     *
     * La condición no es una precaución teórica: un PNG de pocos colores o una
     * imagen que ya venía optimizada salen más pesados al recodificarlos, y un
     * PDF que ya pasó por Ghostscript alguna vez, también. Cuando eso pasa gana
     * el original y la copia se tira.
     *
     * @param  int  $pesoOriginal  El tamaño del original ANTES de nada.
     * @return bool true si el original quedó sustituido.
     */
    public static function sustituirSiEsMasLigero(string $temporal, string $destino, int $pesoOriginal): bool
    {
        $pesoNuevo = is_file($temporal) ? (int) filesize($temporal) : 0;

        if ($pesoNuevo === 0 || $pesoNuevo >= $pesoOriginal) {
            self::borrar($temporal);

            return false;
        }

        if (! rename($temporal, $destino)) {
            self::borrar($temporal);

            return false;
        }

        return true;
    }
}
