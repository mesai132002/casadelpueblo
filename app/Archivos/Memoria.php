<?php

namespace App\Archivos;

use Illuminate\Support\Facades\Log;

/**
 * El techo de memoria de PHP, mientras se manipula una imagen.
 *
 * ─────────────────────────────────────────────────────────────────────────
 * POR QUÉ ESTO ES UNA CLASE Y NO TRES MÉTODOS PRIVADOS
 * ─────────────────────────────────────────────────────────────────────────
 * Vive aparte de CompresorDeImagenes, que es hoy el único sitio de este
 * proyecto que abre una imagen, y no dentro de él como tres métodos privados.
 *
 * El motivo es el mismo por el que existe App\Archivos\Rutas: esta lógica es el
 * REGISTRO DE UN FALLO QUE YA SE PISÓ UNA VEZ —quedarse sin memoria abriendo
 * una foto de teléfono— y el día que aparezca un segundo sitio que abra
 * imágenes (una miniatura, una marca de agua), tenerla suelta hace que se use
 * en vez de copiarse. Una copia duplicada garantiza que el día que alguien la
 * corrija, la corrija en un solo lado y el otro siga roto.
 *
 * LO QUE HAY QUE SABER PARA ENTENDER LA CUENTA: GD trabaja con la imagen
 * DESCOMPRIMIDA en RAM, a 4 bytes por píxel, y necesita a la vez la original y
 * la copia reducida. Una foto de 4000×3000 —lo normal en cualquier teléfono—
 * son ~48 MB solo la original. Con el `memory_limit` de 128 MB que trae PHP de
 * fábrica, eso no cabe.
 *
 * Y quedarse sin memoria NO es un error que se pueda atrapar: es un fatal,
 * tira la petición entera y quien subía la foto ve una pantalla en blanco. O
 * sea: INTENTARLO A CIEGAS ES PEOR QUE NO INTENTARLO. Por eso se mide antes.
 */
class Memoria
{
    /**
     * ¿Hay memoria suficiente para abrir esta imagen y su copia reducida?
     *
     * Se compara contra lo que QUEDA del `memory_limit`, no contra el límite
     * entero: en mitad de una petición de Filament ya hay decenas de megas
     * ocupados.
     *
     * Con `memory_limit = -1` (sin límite) siempre cabe.
     *
     * @param  string  $porQue  Qué se iba a hacer con la imagen. Solo se usa en
     *                          el registro, para que un aviso diga si lo que no
     *                          cupo era una compresión o una miniatura.
     */
    public static function cabeLaImagen(string $ruta, string $porQue): bool
    {
        $limite = self::enBytes((string) ini_get('memory_limit'));

        if ($limite <= 0) {
            return true;
        }

        $dimensiones = @getimagesize($ruta);

        if (! is_array($dimensiones)) {
            // No se pudo leer la cabecera: o no es una imagen, o está rota.
            // Cualquiera de las dos cosas es motivo para no intentar abrirla.
            return false;
        }

        $necesario = (int) ($dimensiones[0] * $dimensiones[1] * 4 * 2.6);
        $disponible = $limite - memory_get_usage(true);

        if ($necesario < $disponible) {
            return true;
        }

        Log::warning('Imagen demasiado grande para abrirla con la memoria disponible; se omite.', [
            'ruta' => basename($ruta),
            'para' => $porQue,
            'pixeles' => $dimensiones[0].'x'.$dimensiones[1],
            'necesario_mb' => (int) round($necesario / 1048576),
            'disponible_mb' => (int) round($disponible / 1048576),
            'como_arreglarlo' => 'Subir memory_limit en el php.ini del servidor, o instalar la extensión Imagick, que no descomprime la imagen entera en RAM.',
        ]);

        return false;
    }

    /**
     * Sube el `memory_limit` al valor pedido, si el actual es menor, y devuelve
     * el que había para poder restaurarlo.
     *
     * QUIEN LLAMA A ESTO TIENE QUE DEVOLVERLO EN UN `finally`. Subir el techo
     * del todo y dejarlo subido daría a cualquier otra petición permiso para
     * comerse el servidor; subirlo aquí y bajarlo al salir acota el permiso a
     * los milisegundos que dura la operación.
     *
     * No comprueba si funcionó: hay servidores donde `memory_limit` está en la
     * lista de directivas que un script no puede tocar, y ahí `ini_set`
     * devuelve false sin más. Da igual — cabeLaImagen() vuelve a leer el límite
     * REAL justo después, así que un ini_set que no surtió efecto termina en
     * «esta imagen no cabe, se omite», que es exactamente lo que debe pasar.
     *
     * @return string El `memory_limit` que había antes, para el `finally`.
     */
    public static function ampliar(string $objetivo): string
    {
        $previo = (string) ini_get('memory_limit');
        $actual = self::enBytes($previo);

        // -1 es «sin límite»: ya es más que cualquier objetivo.
        if ($actual > 0 && $actual < self::enBytes($objetivo)) {
            ini_set('memory_limit', $objetivo);
        }

        return $previo;
    }

    public static function restaurar(string $limite): void
    {
        ini_set('memory_limit', $limite);
    }

    /** «128M», «1G», «-1» → bytes. */
    public static function enBytes(string $valor): int
    {
        $valor = trim($valor);
        $numero = (int) $valor;

        return match (strtolower(substr($valor, -1))) {
            'g' => $numero * 1024 * 1024 * 1024,
            'm' => $numero * 1024 * 1024,
            'k' => $numero * 1024,
            default => $numero,
        };
    }
}
