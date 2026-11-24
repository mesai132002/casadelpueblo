<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use App\Models\Concerns\BorraSusArchivos;
use App\Models\Concerns\EsFichaPublica;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Una NOTICIA o una ACTIVIDAD del sitio (panel → Noticias y actividades).
 *
 * En el código se llama «publicación» porque es el mismo motor del otro sitio
 * de este servidor. Es el contenido de cantidad VARIABLE —lo único que no es
 * plantilla— y por eso vive en su propia tabla y no en el manifiesto de campos.
 *
 *   ficha pública   /noticias/{slug}  (y el enlace corto /{atajo})
 *   portada y PDF   medialibrary (colecciones «portada» y «documentos»)
 *   actividades     fecha_actividad y lugar: cuándo y en qué localidad
 */
class Publicacion extends Model implements HasMedia
{
    // Al borrarla, también las imágenes de su cuerpo que nadie más usa.
    use BorraSusArchivos;
    use EsFichaPublica;
    use InteractsWithMedia;

    protected $table = 'publicaciones';

    public const TIPO_NOTICIA = 'noticia';

    public const ESTADO_BORRADOR = 'borrador';

    public const ESTADO_PUBLICADA = 'publicada';

    /**
     * Los tipos DE FÁBRICA. La fuente de verdad es la tabla
     * `tipos_publicacion` (panel → Noticias y actividades → Tipos); esta
     * lista siembra la tabla la primera vez y sostiene el sitio si la tabla
     * no existe todavía o está vacía. Para leerlos: Publicacion::tipos().
     *
     * @var array<string, string>
     */
    public const TIPOS_DE_FABRICA = [
        self::TIPO_NOTICIA => 'Noticia',
        'encuentro' => 'Encuentro comunitario',
        'jornada' => 'Jornada informativa',
        'reunion' => 'Reunión vecinal',
        'gestion' => 'Seguimiento de gestiones',
    ];

    protected $fillable = [
        'titulo', 'slug', 'atajo', 'resumen', 'cuerpo', 'tipo', 'estado', 'publicada_en', 'creado_por',
        'titulo_seo', 'fecha_actividad', 'lugar',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['publicada_en' => 'datetime', 'fecha_actividad' => 'datetime'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    /**
     * EL TÍTULO PARA GOOGLE Y LA PESTAÑA, o '' si no se escribió uno (2026-11-13).
     *
     * Con texto, la ficha lo usa TAL CUAL como <title> (sin añadirle la marca:
     * se escribe completo en el panel). Vacío, la plantilla usa el título de la
     * ficha + « · La Casa del Pueblo».
     */
    public function tituloEnGoogle(): string
    {
        return trim((string) $this->titulo_seo);
    }

    /**
     * Publicadas y con su fecha ya cumplida.
     *
     * Que la fecha cuente es lo que permite programar una noticia para el
     * lunes sin que aparezca el viernes.
     *
     * @param  Builder<Publicacion>  $query
     */
    public function scopePublicadas(Builder $query): void
    {
        $query->where('estado', self::ESTADO_PUBLICADA)
            ->where(function (Builder $q): void {
                $q->whereNull('publicada_en')->orWhere('publicada_en', '<=', now());
            });
    }

    /**
     * Los tipos EN USO, clave => nombre, en el orden que puso el panel.
     *
     * Es lo que leen el formulario, los filtros del listado y cada tarjeta.
     *
     * @return array<string, string>
     */
    public static function tipos(): array
    {
        return TipoPublicacion::lista();
    }

    /**
     * Nombre legible del tipo.
     *
     * SI EL TIPO YA NO ESTÁ EN LA TABLA —alguien lo borró desde el panel— no se
     * cae ni se inventa otro: se humaniza la clave guardada ('feria-2027' →
     * 'Feria 2027'). La publicación sigue enseñando algo verdadero mientras
     * quien administra decide a qué tipo la mueve.
     */
    public function tipoLegible(): string
    {
        $tipos = self::tipos();

        return $tipos[$this->tipo]
            ?? self::TIPOS_DE_FABRICA[$this->tipo]
            ?? ucfirst(str_replace(['_', '-'], ' ', (string) $this->tipo));
    }

    /** ¿La ve el público ahora mismo? (publicada y con su fecha ya cumplida) */
    public function estaVisible(): bool
    {
        return $this->estado === self::ESTADO_PUBLICADA
            && ($this->publicada_en === null || $this->publicada_en->isPast());
    }

    /** ¿Es una actividad con fecha? (las noticias no la llevan) */
    public function esActividad(): bool
    {
        return $this->fecha_actividad !== null;
    }

    /** URL de la portada, o cadena vacía si no tiene. */
    public function portada(): string
    {
        return $this->getFirstMediaUrl('portada') ?: '';
    }

    public function registerMediaCollections(): void
    {
        /*
         * LAS LISTAS BLANCAS VIVEN TAMBIÉN AQUÍ, y no solo en el formulario del
         * panel. El formulario protege a quien se equivoca; esto protege de
         * quien no pasa por el formulario: medialibrary comprueba el MIME contra
         * esta lista al guardar, así que un archivo que no sea lo que dice ser
         * se rechaza en el modelo.
         *
         * El SVG no está, y no es un olvido: es texto ejecutable con extensión
         * de imagen.
         */
        $this->addMediaCollection('portada')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        $this->addMediaCollection('documentos')
            ->acceptsMimeTypes(['application/pdf']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('tarjeta')
            ->width(720)
            ->height(480)
            ->nonQueued();
    }

    /** La ruta de su ficha (EsFichaPublica). */
    public static function rutaDeFicha(): string
    {
        return 'noticias.show';
    }

    /**
     * Las que ve el público ahora mismo (EsFichaPublica).
     *
     * @return Builder<static>
     */
    public static function visibles(): Builder
    {
        return static::query()->publicadas();
    }
}
