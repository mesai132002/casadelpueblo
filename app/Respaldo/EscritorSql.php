<?php

namespace App\Respaldo;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Escribe SQL de MySQL a un archivo: estructura (CREATE TABLE) y filas (INSERT).
 *
 * Lo usan las dos direcciones del viaje de la base (octubre de 2026):
 *
 *   máquina de desarrollo → servidor   `php artisan sitio:servidor`
 *                                      (App\Console\Commands\PrepararServidor)
 *   servidor → máquina de desarrollo   panel → Superadmin → Descargar datos
 *                                      (App\Respaldo\DescargaDelServidor)
 *
 * UNA SOLA REGLA QUE SOSTIENE A LAS DOS: cada sentencia acaba en «;» y salto de
 * línea, y NINGÚN valor lleva un salto de línea crudo dentro —PDO los escapa
 * como \n—. Por eso `sitio:traer-servidor` puede partir el archivo por «;\n»
 * sin un analizador de SQL y sin riesgo de cortar un texto por la mitad.
 */
class EscritorSql
{
    /** Filas por sentencia INSERT: archivo legible y sin rozar max_allowed_packet. */
    public const FILAS_POR_INSERT = 100;

    /** @param  resource  $archivo */
    public function __construct(private $archivo) {}

    public function escribe(string $texto): void
    {
        fwrite($this->archivo, $texto);
    }

    /** El CREATE TABLE de la base, sin el contador de AUTO_INCREMENT de esta máquina. */
    public function creacionDe(string $tabla): string
    {
        $fila = (array) DB::selectOne('SHOW CREATE TABLE `'.$tabla.'`');
        $sql = (string) ($fila['Create Table'] ?? array_values($fila)[1]);

        return (string) preg_replace('/\s+AUTO_INCREMENT=\d+/', '', $sql);
    }

    /**
     * Los INSERT de una tabla, de FILAS_POR_INSERT en FILAS_POR_INSERT, una fila
     * por renglón para que un `git diff` enseñe qué cambió. Devuelve cuántas.
     *
     * Las columnas van SIEMPRE nombradas: así el archivo entra también en una
     * base con columnas de más (la de desarrollo suele ir una migración por
     * delante del servidor) y el orden de las columnas da igual.
     */
    public function filasDe(string $tabla, ?string $sufijo = null): int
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

        $cabecera = 'INSERT INTO `'.$tabla.'` (`'.implode('`, `', $columnas).'`) VALUES'."\n";

        foreach ($filas->chunk(self::FILAS_POR_INSERT) as $tanda) {
            $renglones = $tanda->map(fn (object $fila): string => '('.implode(', ', array_map(
                fn (string $columna): string => self::literal(((array) $fila)[$columna] ?? null),
                $columnas,
            )).')');

            $this->escribe($cabecera.$renglones->implode(",\n").($sufijo ?? '').";\n");
        }

        return $filas->count();
    }

    /**
     * Un valor como literal de SQL. Las cadenas las escapa PDO con las reglas
     * de la propia conexión (comillas, barras invertidas, saltos de línea).
     */
    public static function literal(mixed $valor): string
    {
        return match (true) {
            $valor === null => 'NULL',
            is_bool($valor) => $valor ? '1' : '0',
            is_int($valor), is_float($valor) => (string) $valor,
            default => DB::connection()->getPdo()->quote((string) $valor),
        };
    }

    /**
     * Las tablas de verdad de la base (sin vistas).
     *
     * @return array<int, string>
     */
    public static function tablasDeLaBase(): array
    {
        return array_map(
            static fn (object $fila): string => (string) array_values((array) $fila)[0],
            DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"),
        );
    }

    /** La zona horaria con la que esta conexión lee y escribe los TIMESTAMP. */
    public static function zonaHoraria(): string
    {
        return (string) (config('database.connections.'.config('database.default').'.timezone') ?? '');
    }
}
