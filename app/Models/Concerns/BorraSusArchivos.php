<?php

namespace App\Models\Concerns;

use App\Respaldo\ArchivosHuerfanos;

/**
 * AL BORRAR UNA FICHA SE BORRA LO SUYO (2026-11-18).
 *
 * Las noticias y actividades. Spatie ya borraba la portada y los documentos (las carpetas public/media/<id>/), pero
 * NO las imágenes de los BLOQUES del cuerpo (public/media/publicaciones/…):
 * borrar una ficha las dejaba en disco, en git y en el servidor para siempre.
 *
 * Ahora, después de borrar la fila, se borran las imágenes del cuerpo que ya
 * no nombra ninguna otra fila del contenido. Una imagen que otra ficha también
 * usa (por ejemplo, porque se copió el bloque) se queda.
 *
 * Funciona igual en el panel del servidor: borra allá lo suyo, que es lo que
 * Spatie ya hacía con las portadas. Nunca hace fallar el borrado.
 *
 * Lo que queda colgando por otros caminos (una imagen quitada del cuerpo al
 * editar, una de «Contenido del sitio» que se cambió) lo encuentra el comando
 * `sitio:limpiar-medios`. Ver App\Respaldo\ArchivosHuerfanos.
 */
trait BorraSusArchivos
{
    public static function bootBorraSusArchivos(): void
    {
        static::deleted(function ($ficha): void {
            ArchivosHuerfanos::borraLosDe($ficha);
        });
    }
}
