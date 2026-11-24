<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Una solicitud del formulario «Queremos escucharte».
 *
 * DATOS PERSONALES DE TERCEROS (nombre, teléfono, localidad). Por eso:
 *
 *   · NUNCA viaja en git ni en el .sql del servidor: es una tabla del servidor
 *     (PrepararServidor::DEL_SERVIDOR) y el respaldo de contenido no la toca;
 *   · «Descargar datos» solo la incluye si se marca la casilla a propósito;
 *   · se borra sola pasados SOLICITUDES_MESES (sitio:depurar-solicitudes);
 *   · guarda CUÁNDO se consintió y sobre qué versión del aviso de privacidad.
 *
 * La ven y la atienden los dos roles del panel (panel → Solicitudes).
 */
class Solicitud extends Model
{
    protected $table = 'solicitudes';

    protected $fillable = [
        'nombre', 'localidad', 'telefono', 'tema', 'descripcion',
        'atendida_en', 'notas', 'consentimiento_en', 'aviso_version',
    ];

    /**
     * Los temas del desplegable, en el orden del formulario. Son los mismos
     * rubros de «¿Cómo podemos orientarte?» más «Otro». El formulario y la
     * validación leen esta lista: un tema que no esté aquí no se acepta.
     *
     * @var array<int, string>
     */
    public const TEMAS = [
        'Atención ciudadana',
        'Campo y comunidades',
        'Orientación social',
        'Participación vecinal',
        'Juventud',
        'Mujeres y familias',
        'Otro',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'atendida_en' => 'datetime',
            'consentimiento_en' => 'datetime',
        ];
    }

    /** @param  Builder<Solicitud>  $query */
    public function scopePendientes(Builder $query): void
    {
        $query->whereNull('atendida_en');
    }

    public function estaAtendida(): bool
    {
        return $this->atendida_en !== null;
    }

    /**
     * El mensaje que se arma para WhatsApp con lo que escribió la persona: el
     * mismo texto que armaba el boceto en el navegador.
     */
    public function mensajeDeWhatsapp(): string
    {
        return "Solicitud para La Casa del Pueblo\n"
            .'Nombre: '.$this->nombre."\n"
            .'Localidad: '.$this->localidad."\n"
            .'Teléfono: '.$this->telefono."\n"
            .'Tema: '.$this->tema."\n"
            .'Descripción: '.$this->descripcion;
    }
}
