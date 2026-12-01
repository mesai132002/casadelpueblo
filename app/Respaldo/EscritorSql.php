<?php

namespace App\Respaldo;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Escribe SQL de POSTGRESQL a un archivo: las filas (INSERT) y lo que hace
 * falta alrededor (nombres entre comillas, contadores de los id). Desde el
 * 2026-11-30 el proyecto es solo PostgreSQL; la estructura (CREATE TABLE) la
 * arma App\Respaldo\EsquemaSql a partir de las migraciones.
 *
 * Lo usan las dos direcciones del viaje de la base:
 *
 *   máquina de desarrollo → servidor   `php artisan sitio:servidor`
 *                                      (App\Console\Commands\PrepararServidor)
 *   servidor → máquina de desarrollo   panel → Superadmin → Descargar datos
 *                                      (App\Respaldo\DescargaDelServidor)
 *
 * UNA SOLA REGLA QUE SOSTIENE A LAS DOS: cada sentencia de DATOS acaba en «;»
 * y salto de línea, y NINGÚN valor lleva un salto de línea crudo dentro —los
 * textos van como E'…' con \n escrito—. Por eso `sitio:traer-servidor` puede
 * partir los datos por «;\n» sin un analizador de SQL y sin riesgo de cortar
 * un texto por la mitad.
 */
class EscritorSql
{
    /** Filas por sentencia INSERT: archivo legible y sentencias de tamaño sano. */
    public const FILAS_POR_INSERT = 100;

    /** @param  resource  $archivo */
    public function __construct(private $archivo) {}

    public function escribe(string $texto): void
    {
        fwrite($this->archivo, $texto);
    }

    /**
     * Los INSERT de una tabla, de FILAS_POR_INSERT en FILAS_POR_INSERT, una fila
     * por renglón para que un `git diff` enseñe qué cambió. Devuelve cuántas.
     *
     * Las columnas van SIEMPRE nombradas: así el archivo entra también en una
     * base con columnas de más y el orden de las columnas da igual.
     *
     * @param  array<int, string>  $anular  Columnas que se escriben como NULL
     *                                     (una referencia a una tabla que la
     *                                     otra base no tiene igual: `creado_por`).
     */
    public function filasDe(string $tabla, ?string $sufijo = null, array $anular = []): int
    {
        $columnas = Schema::getColumnListing($tabla);
        $consulta = DB::table($tabla);

        if (in_array('id', $columnas, true)) {
            $consulta->orderBy('id');
        } else {
            foreach ($columnas as $columna) {
                $consulta->orderBy($columna);
            }
        }

        $filas = $consulta->get();

        if ($filas->isEmpty()) {
            return 0;
        }

        $cabecera = 'INSERT INTO '.self::nombre($tabla).' ('.implode(', ', array_map(self::nombre(...), $columnas)).') VALUES'."\n";

        foreach ($filas->chunk(self::FILAS_POR_INSERT) as $tanda) {
            $renglones = $tanda->map(fn (object $fila): string => '('.implode(', ', array_map(
                fn (string $columna): string => in_array($columna, $anular, true) ? 'NULL' : self::literal(((array) $fila)[$columna] ?? null),
                $columnas,
            )).')');

            $this->escribe($cabecera.$renglones->implode(",\n").($sufijo ?? '').";\n");
        }

        return $filas->count();
    }

    /**
     * Pone el contador del `id` de una tabla por encima del mayor que se
     * insertó. Sin esto, la siguiente fila creada en el panel chocaría con una
     * de las insertadas (PostgreSQL no lo hace solo). Nada si no tiene `id`.
     */
    public function contadorDe(string $tabla): void
    {
        if (! in_array('id', Schema::getColumnListing($tabla), true)) {
            return;
        }

        $t = self::nombre($tabla);
        $this->escribe("SELECT setval(pg_get_serial_sequence('{$t}', 'id'), COALESCE((SELECT MAX(id) FROM {$t}), 1), (SELECT MAX(id) FROM {$t}) IS NOT NULL);\n");
    }

    /**
     * Un valor como literal de PostgreSQL, en UNA línea: los textos van como
     * E'…' con la barra, la comilla y los saltos escritos como escapes.
     */
    public static function literal(mixed $valor): string
    {
        return match (true) {
            $valor === null => 'NULL',
            is_bool($valor) => $valor ? 'TRUE' : 'FALSE',
            is_int($valor), is_float($valor) => (string) $valor,
            default => "E'".strtr((string) $valor, [
                '\\' => '\\\\',
                "'" => "\\'",
                "\n" => '\\n',
                "\r" => '\\r',
                "\t" => '\\t',
                "\0" => '',
            ])."'",
        };
    }

    /** Un nombre de tabla o columna entre comillas dobles. */
    public static function nombre(string $nombre): string
    {
        return '"'.str_replace('"', '""', $nombre).'"';
    }

    /**
     * Las tablas de verdad de la base (sin vistas), en el schema de la conexión.
     *
     * @return array<int, string>
     */
    public static function tablasDeLaBase(): array
    {
        return array_map(
            static fn (object $fila): string => (string) $fila->tablename,
            DB::select('SELECT tablename FROM pg_tables WHERE schemaname = current_schema() ORDER BY tablename'),
        );
    }
}
