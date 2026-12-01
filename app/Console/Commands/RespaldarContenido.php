<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Vuelca el contenido editable a un archivo que SÍ se sube al repositorio.
 *
 * POR QUÉ NO ES OPCIONAL. La base de datos vive en la máquina de quien
 * administra y en ningún otro sitio. Un `git push` se lleva el código; no se
 * lleva ni una coma de lo editado. Este comando es lo que convierte el
 * repositorio en la copia de seguridad de verdad, y por eso se corre DESPUÉS de
 * cada publicación.
 *
 * ESCRIBE **JSON**: las filas como datos, no como sentencias. Quien las vuelve a
 * insertar es el `query builder` (Database\Seeders\RespaldoSeeder). Los valores
 * viajan como datos y los escapa PDO al insertarlos, y se lee en un `git diff`:
 * cambiar un titular enseña una línea cambiada.
 *
 * QUÉ ENTRA: el sitio, las versiones, el contenido editable (textos y Datos de
 * la Casa), los tipos, las noticias y actividades, el carrusel y la tabla
 * `media` de medialibrary. Es decir, TODO lo que se crea desde el panel.
 *
 * QUÉ NO ENTRA, NUNCA, POR NINGÚN MOTIVO: la tabla `solicitudes`. Son datos
 * personales de terceros y el repositorio no es sitio para ellos. Tampoco los
 * usuarios: sus contraseñas, aunque estén cifradas, no se versionan.
 *
 * LA TABLA `media` SÍ ENTRA, y merece su párrafo porque es la que más se olvida.
 * Guarda el nombre, el tamaño y la carpeta de cada archivo subido; los BYTES
 * viven en la tabla `archivos` desde el 2026-11-30 (antes, en public/media), y
 * esa tabla también entra en el respaldo.
 * Sin esta tabla, los archivos llegarían a la otra máquina y ninguna portada se
 * vería: el disco tendría las fotos y la base no sabría de ninguna.
 *
 * CÓMO SE VUELVE A METER: `php artisan sitio:restaurar`, o el seeder
 * directamente para guiones. Ver App\Console\Commands\RestaurarContenido.
 */
class RespaldarContenido extends Command
{
    protected $signature = 'sitio:respaldar {--destino= : Ruta del archivo JSON}';

    protected $description = 'Vuelca el contenido editable a database/respaldos/contenido.json (sin datos personales)';

    /**
     * Las tablas que se respaldan, EN EL ORDEN EN QUE HAY QUE RESTAURARLAS: una
     * fila hija no puede entrar antes que su padre.
     *
     * El orden no es alfabético ni casual:
     *   · `versiones_contenido` y `contenidos_sitio` cuelgan de `sitios`;
     *   · `media` cuelga de todo lo demás, porque apunta a cualquier modelo.
     *
     * ESTE ORDEN VIAJA DENTRO DEL ARCHIVO, en la clave `orden`, y es el que usa
     * la restauración: vacía al revés y llena al derecho. Así, añadir una tabla
     * aquí basta para que los respaldos nuevos la traigan y la coloquen bien,
     * sin tocar el seeder.
     *
     * @var array<int, string>
     */
    public const TABLAS = [
        'sitios',
        'versiones_contenido',
        'contenidos_sitio',
        'tipos_publicacion',
        // Las noticias y actividades. `creado_por` apunta a `users` (tabla del
        // servidor): la importación va sin claves ajenas activas.
        'publicaciones',
        // El carrusel de la portada. Su imagen es una ruta del disco público,
        // no una fila de `media`.
        'diapositivas',
        'media',
        // Los ARCHIVOS subidos (las imágenes y los PDF), en la base desde el
        // 2026-11-30 (App\Archivos\DiscoEnLaBase). Sin claves ajenas.
        'archivos',
    ];

    /** La versión del formato. Sube si el archivo deja de poder leerse igual. */
    public const FORMATO = 2;

    public function handle(): int
    {
        $destino = (string) ($this->option('destino') ?: database_path('respaldos/contenido.json'));

        File::ensureDirectoryExists(dirname($destino));

        $tablas = [];
        $orden = [];
        $total = 0;

        foreach (self::TABLAS as $tabla) {
            /*
             * UNA TABLA QUE TODAVÍA NO EXISTE SE SALTA, con su línea de aviso.
             * Pasa de verdad: quien trae los cambios y corre `sitio:respaldar`
             * antes de `migrate` tendría, si no, un volcado a medias que parece
             * completo. Mejor que falte y se diga, a que falte y no se note.
             */
            if (! Schema::hasTable($tabla)) {
                $this->warn('La tabla '.$tabla.' no existe en esta base: no se respalda. Corre php artisan migrate.');

                continue;
            }

            $filas = $this->filasDe($tabla);

            $orden[] = $tabla;
            $tablas[$tabla] = $filas;
            $total += count($filas);
        }

        $contenido = [
            'formato' => self::FORMATO,
            'aviso' => 'Respaldo del contenido de La Casa del Pueblo. Lo genera «php artisan sitio:respaldar» '
                .'y lo restaura «php artisan sitio:restaurar». NO contiene la tabla solicitudes '
                .'(datos personales) ni users (contraseñas). Las filas viajan como datos, no como SQL.',
            'generado_en' => now()->toDateTimeString(),
            'zona' => (string) config('app.timezone'),
            // De qué motor salió. No cambia cómo se restaura —por eso el formato
            // es JSON— pero dice de dónde viene si algún día hay que mirar una
            // diferencia entre motores.
            'motor' => DB::getDriverName(),
            'orden' => $orden,
            'tablas' => $tablas,
        ];

        /*
         * PRETTY PRINT Y SIN ESCAPAR UNICODE, a propósito: este archivo vive en
         * el repositorio y se mira en un `git diff`. Con todo en una línea y los
         * acentos en \uXXXX, cambiar una coma de un titular enseñaría el archivo
         * entero como una sola línea cambiada y sin poder leerla.
         */
        File::put($destino, json_encode(
            $contenido,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        )."\n");

        $this->info(sprintf('Respaldadas %d filas de %d tablas en %s', $total, count($orden), $destino));
        $this->newLine();
        $this->line('Sin solicitudes y sin usuarios, a propósito.');
        $this->line('Para el servidor, además:  php artisan sitio:servidor  (genera database/servidor/casadelpueblo.sql)');
        $this->line('Ahora:  git add database && git commit -m "Respalda el contenido" && git push');
        $this->newLine();
        $this->line('Las imágenes y los PDF van DENTRO del respaldo (la tabla archivos, desde el 2026-11-30).');

        return self::SUCCESS;
    }

    /**
     * Las filas de una tabla, con los valores ya normalizados.
     *
     * @return array<int, array<string, mixed>>
     */
    private function filasDe(string $tabla): array
    {
        $booleanas = $this->columnasBooleanas($tabla);

        return DB::table($tabla)->get()->map(function (object $fila) use ($booleanas): array {
            $valores = [];

            foreach ((array) $fila as $columna => $valor) {
                $valores[$columna] = in_array($columna, $booleanas, true)
                    ? $this->comoBool($valor)
                    : $valor;
            }

            return $valores;
        })->all();
    }

    /**
     * Qué columnas de la tabla son de verdad un sí/no.
     *
     * HACE FALTA PORQUE CADA MOTOR DEVUELVE LOS BOOLEANOS A SU MANERA: PostgreSQL
     * puede dar `true`, `'t'` o `'1'` según cómo se lea, y MySQL guarda un
     * `tinyint(1)` que llega como `0` o `1`. Si el respaldo escribiera `'t'` en
     * el JSON, insertarlo en el `tinyint` de MySQL —que corre en modo estricto—
     * sería un error de tipo, y el que lo diera no diría «esto venía de
     * PostgreSQL».
     *
     * Aquí se normalizan todos a `true`/`false` de JSON, que los dos motores
     * aceptan sin discusión.
     *
     * @return array<int, string>
     */
    private function columnasBooleanas(string $tabla): array
    {
        return collect(Schema::getColumns($tabla))
            ->filter(fn (array $columna): bool => in_array(
                strtolower((string) ($columna['type_name'] ?? '')),
                ['bool', 'boolean'],
                true,
            ) || strtolower((string) ($columna['type'] ?? '')) === 'tinyint(1)')
            ->pluck('name')
            ->all();
    }

    /** Un sí/no de cualquiera de los dos motores, como booleano de PHP. */
    private function comoBool(mixed $valor): ?bool
    {
        if ($valor === null) {
            return null;
        }

        if (is_bool($valor)) {
            return $valor;
        }

        return in_array(strtolower((string) $valor), ['t', 'true', '1', 'y', 'yes'], true);
    }
}
