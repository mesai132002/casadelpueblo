<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Override de un campo editable (texto, HTML, URL, imagen) para una versión.
 *
 * Su AUSENCIA significa "usa el valor por defecto del blade". Por eso borrar una
 * fila de aquí no rompe nada: la página vuelve al texto de fábrica.
 *
 * NUNCA se consulta esta tabla desde una vista ni desde un controlador: siempre
 * a través de MicrositeContentResolver, que es quien respeta versión, caché y
 * precedencia (§2.5 del reporte, trampa 5).
 */
class ContenidoSitio extends Model
{
    protected $table = 'contenidos_sitio';

    protected $fillable = ['sitio_id', 'version_id', 'locale', 'clave', 'valor', 'ruta_medio'];

    /**
     * EL LOCALE SE LEE SIEMPRE SIN ESPACIOS, venga como venga de la base.
     *
     * ────────────────────────────────────────────────────────────────────
     * POR QUÉ EXISTE ESTE ACCESOR SI LA COLUMNA YA ES VARCHAR
     * ────────────────────────────────────────────────────────────────────
     * Porque la columna fue `char(5)` durante meses, y en PostgreSQL eso
     * rellena con espacios: se guardaba 'es' y se leía 'es   '. Las
     * comparaciones en SQL no lo notaban —`bpchar` ignora los espacios
     * finales—, pero las de PHP sí, y el editor del panel dejó de reconocer
     * su propio contenido guardado. Cada «Publicar» sustituía entonces el
     * sitio entero por los textos de fábrica, sin un solo error.
     *
     * La migración 2026_09_08_000100 arregló la columna y el respaldo se
     * normaliza al entrar (RespaldoSeeder), pero este proyecto se restaura
     * desde volcados SQL escritos a mano en otras máquinas y en otras fechas.
     * Basta una fila con relleno para que el fallo vuelva, y el fallo NO AVISA:
     * borra contenido en silencio.
     *
     * Tres líneas aquí lo vuelven imposible por construcción, y ése es el
     * único nivel de seguridad que vale para un error que no se ve.
     *
     * @return Attribute<string, string>
     */
    protected function locale(): Attribute
    {
        return Attribute::make(
            get: fn (?string $valor): string => trim((string) $valor),
            set: fn (?string $valor): string => trim((string) $valor),
        );
    }

    /**
     * @return BelongsTo<Sitio, $this>
     */
    public function sitio(): BelongsTo
    {
        return $this->belongsTo(Sitio::class, 'sitio_id');
    }

    /**
     * @return BelongsTo<VersionContenido, $this>
     */
    public function version(): BelongsTo
    {
        return $this->belongsTo(VersionContenido::class, 'version_id');
    }
}
