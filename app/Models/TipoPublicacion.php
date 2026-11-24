<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Un tipo de noticia o actividad: Noticia, Encuentro comunitario, Jornada
 * informativa, Reunión vecinal, Seguimiento de gestiones… y los que quiera
 * añadir quien edita (el «+» del desplegable «Tipo», o la pantalla de tipos).
 *
 * LA CLAVE ES LO QUE NO SE TOCA. `publicaciones.tipo` guarda la CLAVE
 * ('encuentro'), no el nombre, así que renombrar el rótulo no mueve ni una
 * fila y no rompe las direcciones /noticias?tipo=encuentro que circulen.
 *
 * DÓNDE SE EDITA: panel → Noticias y actividades → Tipos.
 */
class TipoPublicacion extends Model
{
    protected $table = 'tipos_publicacion';

    protected $fillable = ['clave', 'nombre', 'orden'];

    /**
     * La lista memorizada de esta petición. Null = todavía no se ha leído.
     *
     * @var array<string, string>|null
     */
    private static ?array $memo = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['orden' => 'integer'];
    }

    /**
     * La lista completa, clave => nombre, en el orden del panel.
     *
     * SE MEMORIZA POR PETICIÓN y no se cachea entre peticiones: son cinco filas
     * que se leen varias veces por página (el formulario, los filtros, cada
     * tarjeta), pero también cambian desde el panel, y una caché que hay que
     * acordarse de limpiar es una caché que un día enseña el nombre viejo.
     *
     * SI LA TABLA NO EXISTE TODAVÍA —una base sin migrar, o `migrate` a medias
     * sobre un proyecto ya instalado— devuelve las cinco de fábrica en vez de
     * reventar. El sitio no se cae por un catálogo.
     *
     * @return array<string, string>
     */
    public static function lista(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }

        try {
            if (! Schema::hasTable('tipos_publicacion')) {
                return self::$memo = Publicacion::TIPOS_DE_FABRICA;
            }

            $filas = self::query()
                ->orderBy('orden')
                ->orderBy('nombre')
                ->pluck('nombre', 'clave')
                ->all();
        } catch (Throwable) {
            return self::$memo = Publicacion::TIPOS_DE_FABRICA;
        }

        // Una tabla vacía es tan poco útil como una que no existe: sin tipos, el
        // formulario de publicaciones se quedaría sin opciones y no se podría
        // guardar ninguna.
        return self::$memo = $filas !== [] ? $filas : Publicacion::TIPOS_DE_FABRICA;
    }

    /**
     * Olvida la lista memorizada.
     *
     * Hace falta dentro de UNA MISMA petición cuando algo la cambia y algo más
     * la vuelve a leer después: el panel al guardar un tipo, y las pruebas, que
     * crean tipos y consultan el sitio sin cambiar de proceso.
     */
    public static function olvidar(): void
    {
        self::$memo = null;
    }
}
