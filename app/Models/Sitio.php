<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * El sitio. En singular: aquí hay UNO y solo uno.
 *
 * En disfrutacms esta tabla tiene una fila por micrositio y Filament la usa como
 * inquilino (tenant). Aquí no hay tenancy —lo edita y lo publica la misma
 * persona—, así que la fila se resuelve con Sitio::actual() y el resto del
 * código no vuelve a preguntarse cuál es.
 *
 * La tabla se conserva, y no se sustituye por constantes, por dos razones: es
 * donde vive la paleta (`ajustes`), y es lo que permite añadir mañana un segundo
 * sitio sin rehacer el motor.
 */
class Sitio extends Model
{
    protected $table = 'sitios';

    protected $fillable = ['nombre', 'slug', 'clave', 'dominio', 'activo', 'ajustes'];

    /**
     * Clave del sitio público de La Casa del Pueblo. Coincide con la que registra
     * SitioServiceProvider y con la columna `clave` de su fila.
     */
    public const CLAVE = 'casadelpueblo';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'ajustes' => 'array',
        ];
    }

    /**
     * La fila del sitio, o null si todavía no se ha sembrado.
     *
     * Devuelve null en vez de crearla al vuelo a propósito: sin fila, el
     * resolutor cae a los valores por defecto del blade y la página se pinta
     * igual. Crearla en una petición pública sería escribir en la base al
     * atender a un visitante.
     */
    public static function actual(): ?self
    {
        if (self::$memo === false) {
            self::$memo = static::query()->where('clave', self::CLAVE)->first();
        }

        return self::$memo;
    }

    /**
     * Fila del sitio memorizada por proceso; false mientras no se ha consultado.
     * Una petición pública la pide una vez y ya.
     */
    private static self|null|false $memo = false;

    /** Olvida el memo. La usan los seeders y las pruebas, que sí crean la fila. */
    public static function olvidar(): void
    {
        self::$memo = false;
    }

    /**
     * @return HasMany<VersionContenido, $this>
     */
    public function versiones(): HasMany
    {
        return $this->hasMany(VersionContenido::class, 'sitio_id');
    }
}
