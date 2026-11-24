<?php

namespace App\Console\Commands;

use App\Respaldo\DescargaDelServidor;
use App\Respaldo\RutaDeMedios;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Throwable;
use ZipArchive;

/**
 * Carga en la base LOCAL el .zip de Superadmin → Descargar datos.
 *
 * Es el paso 2 del ciclo que cuenta App\Respaldo\DescargaDelServidor: después de
 * esto, esta máquina tiene lo que se corrigió en el panel del servidor, y el
 * siguiente `sitio:servidor` lo devuelve en lugar de pisarlo.
 *
 * QUÉ HACE, EN ORDEN:
 *   1. Enseña de cuándo es el archivo y qué trae, y pregunta.
 *   2. RESPALDA LO QUE HABÍA AQUÍ en database/respaldos/antes-de-traer-*.json
 *      (ignorado por git). Si lo de aquí era más nuevo, se recupera con
 *      `php artisan sitio:restaurar --archivo=…`.
 *   3. Ejecuta datos.sql dentro de una transacción: si una sola sentencia
 *      falla, la base local se queda como estaba.
 *   4. Copia los archivos subidos en el servidor a public/media/servidor (que
 *      git ignora), sustituyendo la copia anterior.
 *   5. Vacía la caché y apunta la fecha, que `sitio:servidor` enseña después.
 *
 * NUNCA EN PRODUCCIÓN: allí la base ES la del servidor.
 */
class TraerServidor extends Command
{
    protected $signature = 'sitio:traer-servidor
        {archivo : El .zip o el .sql que bajó Superadmin → Descargar datos}
        {--forzar : No preguntar antes de sustituir}';

    protected $description = 'Carga en la base local el .zip (o el .sql) de «Descargar datos» del panel del servidor (contenido, archivos y, si los trae, solicitudes)';

    public function handle(): int
    {
        if (app()->environment('production')) {
            $this->error('Este comando es para la máquina de desarrollo: en producción la base ya es la del servidor.');

            return self::FAILURE;
        }

        $ruta = (string) $this->argument('archivo');
        $zip = null;

        if (! is_file($ruta)) {
            $this->error("No existe {$ruta}.");

            return self::FAILURE;
        }

        /*
         * DOS FORMAS DE LLEGAR (2026-10-26): el .zip (datos + imágenes) o el
         * .sql de «Solo los datos». El .sql lleva lo del manifiesto escrito en
         * sus primeras líneas, y su primera línea es la firma de la casa: sin
         * ella no se carga nada, para que un .sql cualquiera no entre por aquí.
         */
        if (str_ends_with(strtolower($ruta), '.sql')) {
            $sql = (string) file_get_contents($ruta);
            $manifiesto = $this->manifiestoDelSql($sql);

            if ($manifiesto === null) {
                $this->error('Ese .sql no es una descarga de «Descargar datos».');

                return self::FAILURE;
            }
        } else {
            if (! class_exists(ZipArchive::class)) {
                $this->error('Falta la extensión zip de PHP en esta máquina (o usa la descarga «Solo los datos (.sql)»).');

                return self::FAILURE;
            }

            $zip = new ZipArchive;

            if ($zip->open($ruta) !== true) {
                $this->error("No se pudo abrir {$ruta} como .zip.");

                return self::FAILURE;
            }

            $manifiesto = json_decode((string) $zip->getFromName('manifiesto.json'), true);
            $sql = $zip->getFromName('datos.sql');

            if (! is_array($manifiesto) || ! is_string($sql) || ($manifiesto['formato'] ?? null) !== DescargaDelServidor::FORMATO) {
                $this->error('Ese .zip no es una descarga de «Descargar datos» (o es de un formato que este comando no conoce).');

                return self::FAILURE;
            }
        }

        $this->resume($manifiesto);

        if (! $this->option('forzar') && ! $this->confirm('Esto SUSTITUYE el contenido de esta máquina por el del servidor. ¿Seguir?', false)) {
            $this->line('No se tocó nada.');

            return self::SUCCESS;
        }

        // 2. Respaldo de lo que había aquí.
        $respaldo = database_path('respaldos/antes-de-traer-'.now()->format('Ymd-His').'.json');
        Artisan::call('sitio:respaldar', ['--destino' => $respaldo]);
        $this->line("Respaldo de lo que había aquí: {$respaldo}");

        // 3. Los datos, todo o nada.
        try {
            $sentencias = $this->sentenciasDe($sql);

            DB::transaction(function () use ($sentencias): void {
                foreach ($sentencias as $sentencia) {
                    DB::unprepared($sentencia);
                }
            });
        } catch (Throwable $error) {
            DB::unprepared('SET FOREIGN_KEY_CHECKS = 1');
            $this->error('No se cargó nada: '.$error->getMessage());
            $this->line('Si dice que falta una tabla o una columna, corre  php artisan migrate  y vuelve a intentarlo.');

            return self::FAILURE;
        }

        // 4. Los archivos subidos en el servidor (solo vienen en el .zip; con el
        //    .sql, la copia local de public/media/servidor se deja como está).
        $copiados = 0;

        if ($zip !== null) {
            $copiados = $this->copiaArchivos($zip);
            $zip->close();
        }

        // 5. Caché y marca.
        Artisan::call('cache:clear');

        File::ensureDirectoryExists(dirname(DescargaDelServidor::rutaDeLaMarca()));
        File::put(DescargaDelServidor::rutaDeLaMarca(), json_encode([
            'descargado_en' => $manifiesto['descargado_en'] ?? null,
            'desde' => $manifiesto['desde'] ?? null,
            'traido_en' => now()->toDateTimeString(),
            'archivo' => basename($ruta),
            'con_solicitudes' => (bool) ($manifiesto['con_solicitudes'] ?? false),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        $this->newLine();
        $this->info(sprintf('Listo: %d tablas y %d archivos del servidor.', count($manifiesto['tablas'] ?? []), $copiados));
        $this->line('Revisa http://casadelpueblo.test. Después de tus cambios:  php artisan sitio:respaldar  y  php artisan sitio:servidor');

        if ($manifiesto['con_solicitudes'] ?? false) {
            $this->warn('Trae SOLICITUDES (datos personales): borra el .zip cuando ya no lo necesites.');
        }

        return self::SUCCESS;
    }

    /** @param  array<string, mixed>  $manifiesto */
    private function resume(array $manifiesto): void
    {
        $this->info('Descarga de '.($manifiesto['desde'] ?? '?').' del '.($manifiesto['descargado_en'] ?? '?'));

        $filas = [];

        foreach ((array) ($manifiesto['tablas'] ?? []) as $tabla => $cuantas) {
            $filas[] = [$tabla, $cuantas];
        }

        $this->table(['Tabla', 'Filas'], $filas);
        $this->line('Archivos subidos en el servidor: '.(int) ($manifiesto['archivos'] ?? 0));

        if ($manifiesto['con_solicitudes'] ?? false) {
            $this->warn('Incluye la tabla solicitudes (datos personales).');
        }
    }

    /**
     * Lo que diría el manifiesto, leído de las primeras líneas de un datos.sql
     * suelto. Null si no lleva la firma de la casa.
     *
     * @return array<string, mixed>|null
     */
    private function manifiestoDelSql(string $sql): ?array
    {
        if (! str_starts_with($sql, DescargaDelServidor::FIRMA_SQL)) {
            return null;
        }

        $cabecera = substr($sql, 0, 2000);
        $lee = static fn (string $clave): ?string => preg_match('/^-- '.$clave.': (.+)$/m', $cabecera, $m) === 1 ? trim($m[1]) : null;

        // Las tablas que trae, para el resumen: las de sus DELETE.
        preg_match_all('/^DELETE FROM `([a-z0-9_]+)`;$/m', $sql, $tablas);

        return [
            'descargado_en' => $lee('descargado_en'),
            'desde' => $lee('desde'),
            'con_solicitudes' => $lee('con_solicitudes') === 'si',
            'tablas' => array_fill_keys($tablas[1], '—'),
            'archivos' => 0,
        ];
    }

    /**
     * Parte datos.sql en sentencias. Es seguro partir por «;» + salto de línea
     * porque ningún valor lleva un salto de línea crudo (App\Respaldo\EscritorSql).
     *
     * @return array<int, string>
     */
    private function sentenciasDe(string $sql): array
    {
        $sentencias = [];

        foreach (explode(";\n", str_replace("\r\n", "\n", $sql)) as $trozo) {
            $lineas = array_filter(
                explode("\n", $trozo),
                static fn (string $linea): bool => ! str_starts_with(ltrim($linea), '--'),
            );
            $sentencia = trim(implode("\n", $lineas));

            if ($sentencia !== '') {
                $sentencias[] = $sentencia;
            }
        }

        return $sentencias;
    }

    /**
     * Sustituye public/media/servidor por lo que trae el .zip. Solo acepta
     * rutas dentro de media/servidor/ y sin «..»: un .zip no puede escribir
     * fuera de esa carpeta.
     */
    private function copiaArchivos(ZipArchive $zip): int
    {
        $prefijo = 'media/'.RutaDeMedios::CARPETA_DEL_SERVIDOR.'/';
        $destino = DescargaDelServidor::carpetaDeSubidasDelServidor();

        File::deleteDirectory($destino);
        File::ensureDirectoryExists($destino);

        $copiados = 0;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $nombre = str_replace('\\', '/', (string) $zip->getNameIndex($i));

            if (! str_starts_with($nombre, $prefijo) || str_ends_with($nombre, '/') || str_contains($nombre, '..')) {
                continue;
            }

            $relativa = substr($nombre, strlen($prefijo));
            $final = $destino.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relativa);

            File::ensureDirectoryExists(dirname($final));
            File::put($final, (string) $zip->getFromIndex($i));
            $copiados++;
        }

        return $copiados;
    }
}
