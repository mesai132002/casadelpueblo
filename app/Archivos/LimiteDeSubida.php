<?php

namespace App\Archivos;

/**
 * CUÁNTO PESA EL ARCHIVO MÁS GRANDE QUE ESTE SERVIDOR ADMITE DE VERDAD.
 *
 * ─────────────────────────────────────────────────────────────────────────
 * EL FALLO QUE HIZO FALTA PARA ESCRIBIR ESTO
 * ─────────────────────────────────────────────────────────────────────────
 * Al subir la imagen de un producto salía:
 *
 *     «Error durante la subida, validation.uploaded»
 *
 * El mismo dibujo en JPG —más pequeño— entraba sin problema, así que parecía
 * cosa del formato. No lo era.
 *
 * `upload_max_filesize` de esa máquina son 2 MB y el campo prometía 4. Cuando
 * el archivo pasa del límite de PHP, **PHP lo descarta antes de que Laravel
 * exista**: no llega ni al validador. Lo que queda es un campo de subida vacío
 * y el mensaje de arriba, que no dice cuál es el límite, ni que lo haya, ni
 * que el problema esté en el servidor y no en la imagen.
 *
 * Y el PNG entra en el tema por la vía indirecta: un cartel guardado en PNG
 * pesa tres o cuatro veces lo que el mismo cartel en JPG. No es que el PNG
 * falle — es que el PNG es el que cruza el límite.
 *
 * ─────────────────────────────────────────────────────────────────────────
 * QUÉ HACE ESTA CLASE
 * ─────────────────────────────────────────────────────────────────────────
 * Que el formulario prometa lo que la máquina puede cumplir. El campo se queda
 * con el MENOR de los dos números —el que quiere el diseño y el que admite el
 * servidor—, así que un archivo demasiado grande se rechaza EN EL NAVEGADOR,
 * antes de subir nada, con el mensaje normal de Filament: «el archivo no puede
 * pesar más de X».
 *
 * ─────────────────────────────────────────────────────────────────────────
 * NO SE TOCA EL php.ini, Y ES DELIBERADO
 * ─────────────────────────────────────────────────────────────────────────
 * Subir el límite del servidor es la otra mitad del arreglo, y es una decisión
 * de cada máquina: la del jefe, la de quien programa y la del servidor de
 * producción no tienen por qué coincidir. Esta clase hace que el sitio SE
 * ADAPTE a la que le toque, en vez de exigir que todas estén configuradas
 * igual — que es lo que fallaría en silencio el día del despliegue.
 *
 * Cómo subirlo, si se quiere: `php artisan archivos:comprobar` lo dice.
 */
class LimiteDeSubida
{
    /**
     * El tope real de un campo de subida, en kilobytes.
     *
     * @param  int  $deseado  Lo que pediría el diseño si el servidor no
     *                        estorbara. Se respeta cuando cabe.
     */
    public static function kilobytes(int $deseado): int
    {
        return min($deseado, self::delServidor());
    }

    /**
     * Lo máximo que admite PHP, en kilobytes.
     *
     * SON DOS DIRECTIVAS Y MANDA LA MENOR. `upload_max_filesize` acota cada
     * archivo; `post_max_size` acota el envío ENTERO, con el archivo y el resto
     * del formulario dentro. Mirar solo la primera deja pasar un archivo que
     * cabe y un envío que no, y eso vuelve a dar el mismo error mudo.
     */
    public static function delServidor(): int
    {
        $subida = self::aKilobytes((string) ini_get('upload_max_filesize'));
        $envio = self::aKilobytes((string) ini_get('post_max_size'));

        /*
         * Un cero o un valor vacío en `post_max_size` significa «sin límite».
         * Se descarta en vez de dejar que gane el mínimo, que sería 0 y
         * bloquearía todas las subidas.
         */
        $topes = array_filter([$subida, $envio], static fn (int $kb): bool => $kb > 0);

        // Sin ninguna directiva legible, se deja pasar: no es tarea de esta
        // clase impedir subidas, solo evitar prometer de más.
        return $topes === [] ? PHP_INT_MAX : (int) min($topes);
    }

    /**
     * La ayuda del campo, con el peso máximo escrito al final.
     *
     * VA EN EL TEXTO DE AYUDA Y NO SOLO EN EL MENSAJE DE ERROR, porque el
     * momento útil para enterarse de que hay un tope es ANTES de elegir el
     * archivo. Y cuando el tope lo impone el servidor —no el diseño— se dice,
     * porque es lo que convierte «no me deja» en «hay que tocar el php.ini».
     */
    public static function ayuda(string $texto, int $deseado = 4096): string
    {
        $tope = self::kilobytes($deseado);
        $aviso = ' Hasta '.self::legible($tope).'.';

        if ($tope < $deseado) {
            $aviso .= ' ⚠ Este servidor no admite más: su «upload_max_filesize» está en '
                .self::legible(self::delServidor())
                .'. Corre «php artisan archivos:comprobar» para saber cómo subirlo.';
        }

        return rtrim($texto).$aviso;
    }

    /** «2M» → 2048. Entiende K, M y G, que es lo que escribe un php.ini. */
    private static function aKilobytes(string $valor): int
    {
        $valor = trim($valor);

        if ($valor === '') {
            return 0;
        }

        $numero = (int) $valor;
        $unidad = strtoupper(substr($valor, -1));

        return match ($unidad) {
            'G' => $numero * 1024 * 1024,
            'M' => $numero * 1024,
            'K' => $numero,
            // Sin sufijo, un php.ini cuenta en BYTES.
            default => (int) ($numero / 1024),
        };
    }

    /** 2048 → «2 MB». Para que la ayuda se lea como se habla. */
    private static function legible(int $kilobytes): string
    {
        return $kilobytes >= 1024
            ? rtrim(rtrim(number_format($kilobytes / 1024, 1, '.', ''), '0'), '.').' MB'
            : $kilobytes.' KB';
    }
}
