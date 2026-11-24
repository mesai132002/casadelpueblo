<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Una versión del contenido del sitio: un juego completo de overrides.
 *
 * Solo hay dos que importen y las dos son únicas por sitio:
 *
 *   borrador   lo que quien edita está tocando. Se ve en la vista previa
 *              firmada y en ningún otro sitio.
 *   publicada  lo que ve el público. Se reemplaza al pulsar «Publicar», que
 *              clona el borrador encima y limpia la caché.
 *
 * Sin circuito de aprobación intermedio (§2.2 del reporte): aquí edita y publica
 * la misma persona, y un paso de revisión solo añadiría clics.
 */
class VersionContenido extends Model
{
    protected $table = 'versiones_contenido';

    public const ESTADO_BORRADOR = 'draft';

    public const ESTADO_PUBLICADA = 'published';

    protected $fillable = ['sitio_id', 'etiqueta', 'estado'];

    /**
     * @return BelongsTo<Sitio, $this>
     */
    public function sitio(): BelongsTo
    {
        return $this->belongsTo(Sitio::class, 'sitio_id');
    }

    /**
     * @return HasMany<ContenidoSitio, $this>
     */
    public function contenidos(): HasMany
    {
        return $this->hasMany(ContenidoSitio::class, 'version_id');
    }

    /** Borrador del sitio; lo crea si aún no existe. Uno por sitio. */
    public static function borradorDe(Sitio $sitio): self
    {
        return static::firstOrCreate([
            'sitio_id' => $sitio->getKey(),
            'estado' => self::ESTADO_BORRADOR,
        ]);
    }

    /** Versión publicada, o null si nunca se ha publicado (= valores de fábrica). */
    public static function publicadaDe(Sitio $sitio): ?self
    {
        return static::query()
            ->where('sitio_id', $sitio->getKey())
            ->where('estado', self::ESTADO_PUBLICADA)
            ->first();
    }
}
