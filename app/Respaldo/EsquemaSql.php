<?php

namespace App\Respaldo;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * LA ESTRUCTURA DE LA BASE, EN SQL DE POSTGRESQL, SACADA DE LAS MIGRACIONES
 * (2026-11-30, el paso a PostgreSQL).
 *
 * PostgreSQL no tiene un «SHOW CREATE TABLE» como el de MySQL. En vez de
 * reconstruir cada tabla leyendo el catálogo, se corren las migraciones en
 * modo «pretend» (DB::pretend): Laravel escribe exactamente el SQL que
 * ejecutaría —CREATE TABLE, índices, claves únicas y ajenas— SIN ejecutar
 * nada. Es el mismo SQL que crea las tablas con `php artisan migrate`.
 *
 * Lo usa `php artisan sitio:servidor` (App\Console\Commands\PrepararServidor).
 * Antes de usarlo, ese comando comprueba que no haya migraciones sin correr:
 * así la estructura de las migraciones ES la de la base.
 */
class EsquemaSql
{
    /**
     * Las sentencias de cada tabla, en el orden en que las crean las
     * migraciones: tabla → ['crea' => [...], 'ajenas' => [...]]. Las claves
     * ajenas van aparte para añadirlas al final, con los datos ya dentro.
     *
     * @return array<string, array{crea: array<int, string>, ajenas: array<int, string>}>
     */
    public static function porTabla(): array
    {
        $migrador = app('migrator');
        $archivos = $migrador->getMigrationFiles(array_merge([database_path('migrations')], $migrador->paths()));

        $consultas = DB::connection()->pretend(function () use ($archivos): void {
            foreach ($archivos as $ruta) {
                // Las migraciones del proyecto son clases anónimas: el archivo
                // devuelve el objeto.
                $migracion = require $ruta;

                if (is_object($migracion) && method_exists($migracion, 'up')) {
                    $migracion->up();
                }
            }
        });

        $tablas = [];

        foreach ($consultas as $consulta) {
            $sql = trim((string) $consulta['query']);

            if (($consulta['bindings'] ?? []) !== []) {
                throw new RuntimeException('Una migración usa valores enlazados en su estructura y no se puede escribir tal cual: '.$sql);
            }

            $tabla = self::tablaDe($sql);

            if ($tabla === null) {
                throw new RuntimeException('No se sabe a qué tabla pertenece esta sentencia de una migración: '.$sql);
            }

            $tablas[$tabla] ??= ['crea' => [], 'ajenas' => []];
            $tablas[$tabla][str_contains(strtolower($sql), ' foreign key ') ? 'ajenas' : 'crea'][] = $sql;
        }

        return $tablas;
    }

    /**
     * La tabla `migrations` no la crea ninguna migración: la crea Laravel. Es
     * la misma que hace `php artisan migrate` en PostgreSQL.
     */
    public static function tablaDeMigraciones(): string
    {
        return 'create table "migrations" ("id" serial not null primary key, "migration" varchar(255) not null, "batch" integer not null)';
    }

    /** La tabla que nombra una sentencia de estructura, o null. */
    public static function tablaDe(string $sql): ?string
    {
        foreach ([
            '/^(?:create|alter) table (?:if (?:not )?exists )?"([^"]+)"/i',
            '/^create (?:unique )?index .*? on "([^"]+)"/i',
            '/^comment on (?:column|table) "([^"]+)"/i',
        ] as $patron) {
            if (preg_match($patron, $sql, $m) === 1) {
                return $m[1];
            }
        }

        return null;
    }

    /** La tabla a la que apunta una clave ajena (`references "users"`). */
    public static function referenciaDe(string $sql): ?string
    {
        return preg_match('/ references "([^"]+)"/i', $sql, $m) === 1 ? $m[1] : null;
    }
}
