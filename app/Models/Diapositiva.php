<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Una imagen del carrusel de la portada (panel → Carrusel).
 *
 * En el sitio: la imagen con su TÍTULO encima. Al pulsarla se abre a pantalla
 * completa con su DESCRIPCIÓN y, si tiene destino, un botón que lleva a:
 *
 *   seccion   una sección de la misma página (#quienes-somos, #contacto…)
 *   noticia   la ficha de una noticia o actividad PUBLICADA
 *   url       otra página, fuera del sitio
 *   ninguno   sin botón
 *
 * Pinta: modules/casadelpueblo/resources/views/partials/carrusel.blade.php
 */
class Diapositiva extends Model
{
    protected $table = 'diapositivas';

    public const DESTINO_NINGUNO = 'ninguno';

    public const DESTINO_SECCION = 'seccion';

    public const DESTINO_NOTICIA = 'noticia';

    public const DESTINO_URL = 'url';

    /** @var array<string, string> */
    public const DESTINOS = [
        self::DESTINO_NINGUNO => 'Sin botón',
        self::DESTINO_SECCION => 'A una sección de esta página',
        self::DESTINO_NOTICIA => 'A una noticia o actividad',
        self::DESTINO_URL => 'A otra página (fuera del sitio)',
    ];

    protected $fillable = [
        'titulo', 'descripcion', 'imagen', 'texto_alternativo',
        'destino_tipo', 'destino_valor', 'destino_rotulo', 'nueva_pestana',
        'activa', 'orden',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
            'nueva_pestana' => 'boolean',
            'orden' => 'integer',
        ];
    }

    /**
     * Al borrar la diapositiva se borra su imagen: nadie más la usa (cada
     * diapositiva sube la suya). Sin esto, public/media/carrusel se llenaría
     * de imágenes huérfanas que viajarían al servidor en cada push.
     */
    protected static function booted(): void
    {
        static::deleted(function (self $diapositiva): void {
            $ruta = (string) $diapositiva->imagen;

            if ($ruta !== '' && ! self::query()->where('imagen', $ruta)->exists()) {
                Storage::disk('public')->delete($ruta);
            }
        });

        // Al cambiar la imagen, la anterior también sobra.
        static::updated(function (self $diapositiva): void {
            $anterior = (string) $diapositiva->getOriginal('imagen');

            if ($diapositiva->wasChanged('imagen') && $anterior !== ''
                && ! self::query()->where('imagen', $anterior)->exists()) {
                Storage::disk('public')->delete($anterior);
            }
        });
    }

    /**
     * Las que se ven, en su orden.
     *
     * @param  Builder<Diapositiva>  $query
     */
    public function scopeVisibles(Builder $query): void
    {
        $query->where('activa', true)->orderBy('orden')->orderBy('id');
    }

    public function urlDeImagen(): string
    {
        return filled($this->imagen) ? Storage::disk('public')->url($this->imagen) : '';
    }

    /**
     * A dónde lleva el botón de la imagen abierta, o '' si no lleva a ninguna
     * parte. Una noticia que ya no está publicada tampoco: un botón a un 404
     * es peor que no tenerlo.
     */
    public function urlDeDestino(): string
    {
        $valor = trim((string) $this->destino_valor);

        return match ($this->destino_tipo) {
            self::DESTINO_SECCION => preg_match('/^[a-z0-9][a-z0-9-]*$/', ltrim($valor, '#')) === 1
                ? '#'.ltrim($valor, '#')
                : '',
            self::DESTINO_NOTICIA => (string) (Publicacion::visibles()->whereKey((int) $valor)->first()?->urlDeFicha() ?? ''),
            self::DESTINO_URL => preg_match('#^https?://#i', $valor) === 1 ? $valor : '',
            default => '',
        };
    }

    /** ¿El destino sale de esta página? (para abrir en pestaña nueva) */
    public function destinoEsExterno(): bool
    {
        return $this->destino_tipo === self::DESTINO_URL;
    }

    /** El texto del botón: el escrito en el panel o uno según el destino. */
    public function rotuloDeDestino(): string
    {
        $rotulo = trim((string) $this->destino_rotulo);

        if ($rotulo !== '') {
            return $rotulo;
        }

        return match ($this->destino_tipo) {
            self::DESTINO_NOTICIA => 'Leer la noticia',
            self::DESTINO_URL => 'Abrir el enlace',
            default => 'Ver más',
        };
    }
}
