<?php

namespace App\Console\Commands;

use App\Respaldo\ArchivosHuerfanos;
use App\Respaldo\DescargaDelServidor;
use App\Respaldo\EscritorSql;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Arma el ÚNICO archivo que el servidor necesita para poner su base al día:
 * database/servidor/casadelpueblo.sql. Y antes de que se suba, comprueba que el
 * repositorio lleve todo lo que el servidor no puede fabricar por su cuenta.
 *
 * ─────────────────────────────────────────────────────────────────────────
 * POR QUÉ EXISTE (octubre de 2026)
 * ─────────────────────────────────────────────────────────────────────────
 * En el servidor NO se puede correr Composer, y la regla
 * acordada con quien lo administra es que ahí solo se hacen DOS cosas:
 *
 *   1. `git pull`
 *   2. importar este .sql en la base (phpMyAdmin → Importar, o `mysql < …`)
 *
 * Nada de `php artisan migrate`, ni `db:seed`, ni `storage:link`, ni
 * `config:cache`. Así que todo lo que esos comandos hacían en el servidor lo
 * tiene que traer el repositorio ya hecho: vendor/ (las dependencias), las
 * imágenes en public/media, y este archivo con las tablas y el contenido.
 *
 * EL MISMO ARCHIVO SIRVE CON LA BASE VACÍA Y CON LA BASE LLENA. Si quien
 * administra el servidor borra la base entera y la vuelve a crear vacía, el
 * .sql crea todas las tablas; si la base ya tiene datos, solo sustituye el
 * contenido y deja en paz lo que nació en el servidor. No hace falta elegir.
 *
 * ─────────────────────────────────────────────────────────────────────────
 * LAS TRES CLASES DE TABLA, Y QUÉ LE HACE EL .sql A CADA UNA
 * ─────────────────────────────────────────────────────────────────────────
 *   DE CONTENIDO  Lo que se edita en el panel (las mismas que respalda
 *                 `sitio:respaldar`) y `migrations`. Se BORRAN y se vuelven a
 *                 crear con sus filas: el servidor queda idéntico a esta
 *                 máquina. POR ESO, ANTES DE GENERARLO, hay que traer lo que se
 *                 corrigió en el panel del servidor (`sitio:traer-servidor`):
 *                 si no, esas correcciones se pierden. El comando lo avisa.
 *
 *   DEL SERVIDOR  `users`, `solicitudes` (datos personales de quien llena el
 *                 formulario EN el servidor), sesiones, caché y colas. Solo se
 *                 CREAN SI FALTAN; nunca se borran ni se vacían, porque lo que
 *                 tienen dentro nació allí y no existe en ningún otro sitio.
 *                 Excepción: `cache` y `cache_locks` SÍ se vacían. El contenido
 *                 se guarda en caché para siempre (MicrositeContentResolver), y
 *                 sin vaciarla el servidor seguiría enseñando el contenido
 *                 viejo después de importar el nuevo.
 *
 *   OTRAS         Cualquier tabla que no esté en ninguna de las dos listas
 *                 (una migración nueva que nadie clasificó, p. ej. métricas que
 *                 se acumulan en el servidor). Se trata como del servidor —se
 *                 crea si falta, sin datos— y el comando lo avisa: es más
 *                 seguro no mandar datos que mandar los equivocados.
 *
 * CUIDADO CON UNA MIGRACIÓN QUE CAMBIE UNA TABLA DEL SERVIDOR (añadir una
 * columna a `users` o a `solicitudes`): «crear si falta» no la añade, porque la
 * tabla ya existe. Ese cambio necesita su `ALTER TABLE` escrito a mano en
 * database/servidor/cambios-tablas-servidor.sql, que este comando pega al final
 * del archivo si existe. Ver el reporte del proyecto, regla 11.
 *
 * ─────────────────────────────────────────────────────────────────────────
 * LAS CUENTAS DEL PANEL NO VIAJAN EN GIT
 * ─────────────────────────────────────────────────────────────────────────
 * `--usuarios` escribe aparte database/servidor/usuarios.sql con las filas de
 * `users` (contraseñas cifradas incluidas). Está en el .gitignore: se manda a
 * quien administra el servidor por un canal privado, solo cuando hace falta
 * (el primer despliegue, o una cuenta nueva). Inserta o actualiza por correo;
 * no borra a nadie.
 */
class PrepararServidor extends Command
{
    protected $signature = 'sitio:servidor
        {--usuarios : Además escribe database/servidor/usuarios.sql con las cuentas del panel (NO viaja en git)}
        {--destino= : Carpeta de salida (por defecto database/servidor)}';

    protected $description = 'Genera database/servidor/casadelpueblo.sql (tablas + contenido, MySQL) y revisa que el repositorio esté listo para el servidor';

    /**
     * Las tablas que pertenecen al servidor: se crean si faltan y su contenido
     * no se toca nunca (salvo la caché, ver VACIAR).
     *
     * @var array<int, string>
     */
    public const DEL_SERVIDOR = [
        'users',
        'password_reset_tokens',
        'sessions',
        'solicitudes',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
    ];

    /** @var array<int, string> */
    private const VACIAR = ['cache', 'cache_locks'];

    public function handle(): int
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->error('Este comando solo sabe escribir SQL de MySQL/MariaDB, y esta base es '.DB::getDriverName().'.');

            return self::FAILURE;
        }

        /*
         * MIGRACIONES PENDIENTES = .sql INCOMPLETO (2026-11-17).
         *
         * El .sql copia la ESTRUCTURA de esta base. Si aquí falta correr una
         * migración, el servidor recibe las tablas sin sus columnas nuevas y el
         * fallo sale allá, en el panel, al guardar («Unknown column…»), donde no
         * hay forma de arreglarlo sin un comando. Se para antes de escribir
         * nada. Se vio en la revisión antes del push: la del 2026-11-13 (título
         * para Google y firma de las publicaciones) era justo de este tipo.
         */
        $pendientes = $this->migracionesPendientes();

        if ($pendientes !== []) {
            $this->error('Hay migraciones sin correr en esta base: '.implode(', ', $pendientes).'.');
            $this->line('Corre  php artisan migrate  y vuelve a intentarlo. No se escribió ningún .sql.');

            return self::FAILURE;
        }

        $carpeta = rtrim((string) ($this->option('destino') ?: database_path('servidor')), '/\\');
        File::ensureDirectoryExists($carpeta);

        $existentes = EscritorSql::tablasDeLaBase();
        $deContenido = array_values(array_unique(array_merge(['migrations'], RespaldarContenido::TABLAS)));

        $faltan = array_diff($deContenido, $existentes);

        if ($faltan !== []) {
            $this->error('Faltan tablas en esta base: '.implode(', ', $faltan).'. Corre php artisan migrate y vuelve a intentarlo.');

            return self::FAILURE;
        }

        $otras = array_values(array_diff($existentes, $deContenido, self::DEL_SERVIDOR));
        $delServidor = array_values(array_intersect($existentes, array_merge(self::DEL_SERVIDOR, $otras)));

        foreach ($otras as $tabla) {
            $this->warn("La tabla {$tabla} no está clasificada: viaja SIN datos (se crea si falta). Si es contenido, añádela a RespaldarContenido::TABLAS.");
        }

        $ruta = $carpeta.DIRECTORY_SEPARATOR.'casadelpueblo.sql';
        $filas = $this->escribeVolcado($ruta, $deContenido, $delServidor);

        $this->info(sprintf('Escrito %s: %d tablas de contenido (%d filas) y %d del servidor.', $ruta, count($deContenido), $filas, count($delServidor)));

        if ($this->option('usuarios')) {
            $rutaUsuarios = $carpeta.DIRECTORY_SEPARATOR.'usuarios.sql';
            $cuentas = $this->escribeUsuarios($rutaUsuarios);
            $this->info("Escrito {$rutaUsuarios}: {$cuentas} cuentas. NO VIAJA EN GIT: mándalo por un canal privado.");
        }

        $this->newLine();
        $problemas = $this->revisaElRepositorio();

        $this->newLine();
        $this->line('Siguiente:  git add . && git commit -m "…" && git push (a los dos remotos)');
        $this->line('En el servidor:  git pull  y después importar database/servidor/casadelpueblo.sql');

        return $problemas === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @param  array<int, string>  $deContenido
     * @param  array<int, string>  $delServidor
     */
    private function escribeVolcado(string $ruta, array $deContenido, array $delServidor): int
    {
        $archivo = fopen($ruta, 'wb');
        $sql = new EscritorSql($archivo);
        $zona = EscritorSql::zonaHoraria();

        $sql->escribe(<<<SQL
        -- ===========================================================================
        -- La Casa del Pueblo — base de datos para el servidor (MySQL / MariaDB)
        -- ===========================================================================
        -- Generado: {$this->ahora()} con «php artisan sitio:servidor». NO SE EDITA A
        -- MANO: se vuelve a generar en la máquina de desarrollo antes de cada push.
        --
        -- CÓMO SE USA EN EL SERVIDOR, después de `git pull`:
        --   phpMyAdmin → la base del sitio → Importar → este archivo → Continuar
        --   o bien:  mysql -u USUARIO -p BASE < database/servidor/casadelpueblo.sql
        --
        -- SIRVE IGUAL CON LA BASE VACÍA (recién creada) QUE CON LA BASE EN USO:
        --   · Tablas de contenido y `migrations`: las BORRA y las vuelve a crear con
        --     las filas de la máquina de desarrollo (que antes trajo lo corregido en
        --     el panel del servidor con «Descargar datos»).
        --   · `users`, `solicitudes`, sesiones y colas: solo las CREA SI FALTAN. Nunca
        --     borra cuentas ni las solicitudes que llegaron por el formulario.
        --   · Vacía la caché, para que el sitio enseñe el contenido nuevo al momento.
        --
        -- Se puede importar las veces que haga falta: el resultado es el mismo.
        -- ===========================================================================

        SET NAMES utf8mb4;
        SET FOREIGN_KEY_CHECKS = 0;
        SET UNIQUE_CHECKS = 0;
        SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

        SQL);

        /*
         * LA MISMA ZONA HORARIA QUE LA SESIÓN QUE LEYÓ LOS DATOS. Las columnas
         * TIMESTAMP de MySQL se guardan convertidas a UTC con la zona de la
         * sesión: leídas aquí con -06:00 y escritas allá con la zona del
         * servidor, todas las fechas se moverían horas, sin ningún error.
         */
        if ($zona !== '') {
            $sql->escribe("SET time_zone = '".addslashes($zona)."';\n\n");
        } else {
            $this->warn('DB_TIMEZONE está vacía: el .sql no fija la zona horaria y las fechas pueden moverse al importar.');
        }

        $sql->escribe("-- ---------------------------------------------------------------------------\n");
        $sql->escribe("-- 1. Tablas del servidor: se crean si faltan y su contenido no se toca\n");
        $sql->escribe("-- ---------------------------------------------------------------------------\n\n");

        foreach ($delServidor as $tabla) {
            $sql->escribe(preg_replace('/^CREATE TABLE /', 'CREATE TABLE IF NOT EXISTS ', $sql->creacionDe($tabla), 1).";\n\n");
        }

        foreach (array_intersect(self::VACIAR, $delServidor) as $tabla) {
            $sql->escribe("DELETE FROM `{$tabla}`;\n");
        }

        $sql->escribe("\n-- ---------------------------------------------------------------------------\n");
        $sql->escribe("-- 2. Tablas de contenido: se sustituyen enteras\n");
        $sql->escribe("-- ---------------------------------------------------------------------------\n");

        $total = 0;

        foreach ($deContenido as $tabla) {
            $sql->escribe("\n-- {$tabla}\n");
            $sql->escribe("DROP TABLE IF EXISTS `{$tabla}`;\n");
            $sql->escribe($sql->creacionDe($tabla).";\n");
            $total += $sql->filasDe($tabla);
        }

        $manuales = database_path('servidor/cambios-tablas-servidor.sql');

        if (is_file($manuales)) {
            $sql->escribe("\n-- ---------------------------------------------------------------------------\n");
            $sql->escribe("-- 3. Cambios escritos a mano para tablas del servidor\n");
            $sql->escribe("--    (database/servidor/cambios-tablas-servidor.sql)\n");
            $sql->escribe("-- ---------------------------------------------------------------------------\n\n");
            $sql->escribe(rtrim((string) file_get_contents($manuales))."\n");
        }

        $sql->escribe("\nSET FOREIGN_KEY_CHECKS = 1;\nSET UNIQUE_CHECKS = 1;\n");

        fclose($archivo);

        return $total;
    }

    /**
     * Las cuentas del panel, para el primer despliegue o una cuenta nueva.
     * Inserta o ACTUALIZA por correo: nunca borra a nadie del servidor.
     */
    private function escribeUsuarios(string $ruta): int
    {
        $archivo = fopen($ruta, 'wb');
        $sql = new EscritorSql($archivo);

        $sql->escribe(<<<SQL
        -- La Casa del Pueblo — cuentas del panel /admin. Generado: {$this->ahora()}
        -- CONTIENE CONTRASEÑAS CIFRADAS. NO SE SUBE A GIT; se manda por un canal privado.
        -- Se importa DESPUÉS de database/servidor/casadelpueblo.sql. Crea las cuentas
        -- que falten y pone al día las que ya existen (por correo). No borra ninguna.

        SET NAMES utf8mb4;

        SQL);

        $actualiza = implode(', ', array_map(
            static fn (string $c): string => "`{$c}` = VALUES(`{$c}`)",
            array_values(array_diff(Schema::getColumnListing('users'), ['id'])),
        ));

        $cuentas = $sql->filasDe('users', ' ON DUPLICATE KEY UPDATE '.$actualiza);

        fclose($archivo);

        return $cuentas;
    }

    /**
     * Lo que el servidor no puede fabricar y tiene que traer el repositorio.
     * Devuelve cuántos problemas encontró (los avisos no cuentan).
     */
    /**
     * Las migraciones del proyecto que esta base todavía no ha corrido.
     *
     * @return array<int, string>
     */
    private function migracionesPendientes(): array
    {
        $migrador = app('migrator');

        if (! $migrador->repositoryExists()) {
            return ['(la tabla migrations no existe)'];
        }

        $archivos = $migrador->getMigrationFiles(array_merge([database_path('migrations')], $migrador->paths()));
        $corridas = $migrador->getRepository()->getRan();

        return array_values(array_diff(array_keys($archivos), $corridas));
    }

    private function revisaElRepositorio(): int
    {
        $problemas = 0;
        $this->line('Revisión para el servidor:');

        // 1. PHP: el del servidor es 8.4. Con otro aquí, vendor/ puede traer
        //    paquetes que allá no arrancan.
        if (PHP_MAJOR_VERSION === 8 && PHP_MINOR_VERSION === 4) {
            $this->line('  [ok] PHP '.PHP_VERSION);
        } else {
            $this->warn('  [!!] PHP '.PHP_VERSION.' en esta máquina; el servidor usa 8.4. En Herd: herd isolate 8.4');
        }

        // 2. vendor/: viaja en git, así que no puede llevar enlaces de Windows.
        $psr4 = base_path('vendor/composer/autoload_psr4.php');

        if (! is_file(base_path('vendor/autoload.php')) || ! is_file($psr4)) {
            $this->error('  [XX] Falta vendor/. Corre composer install antes de subir: el servidor no puede.');
            $problemas++;
        } elseif (is_dir(base_path('vendor/casadelpueblo')) || str_contains((string) file_get_contents($psr4), '/casadelpueblo/sitio')) {
            $this->error('  [XX] vendor/ tiene el módulo como enlace (vendor/casadelpueblo). Bórralo y corre: composer dump-autoload');
            $problemas++;
        } else {
            $this->line('  [ok] vendor/ sin enlaces');
        }

        // 3. Los archivos que la base nombra tienen que estar en public/media.
        [$faltan, $delServidor] = $this->archivosQueFaltan();

        if ($faltan === []) {
            $this->line('  [ok] public/media tiene todos los archivos subidos aquí que nombra la base');
        } else {
            $this->warn('  [!!] '.count($faltan).' archivos nombrados en la base no están en public/media (saldrá la imagen de fábrica):');

            foreach (array_slice($faltan, 0, 10) as $ruta) {
                $this->warn('       '.$ruta);
            }
        }

        if ($delServidor > 0) {
            $this->line("  [ok] {$delServidor} archivos se subieron en el panel del servidor: viven allá (public/media/servidor) y no viajan en git");
        }

        // 3 bis (2026-11-18). Lo contrario: archivos en public/media que ya no
        //    usa nadie. No impide subir, pero viajarían al servidor como basura.
        $sobran = ArchivosHuerfanos::busca();

        if ($sobran === []) {
            $this->line('  [ok] public/media sin archivos sobrantes');
        } else {
            $this->warn('  [!!] '.count($sobran).' archivos de public/media no los usa nadie (basura que subiría al servidor). Revísalos con:');
            $this->warn('       php artisan sitio:limpiar-medios        y bórralos con --borrar (después de sitio:traer-servidor)');
        }

        // 4. ¿Se trajo lo corregido en el panel del servidor? Si no, se pisa.
        $this->revisaLaUltimaTraida();

        return $problemas;
    }

    /**
     * Las rutas que nombra la base y no están en disco, separando las que se
     * subieron en el servidor (esas viven allá y no tienen por qué estar aquí).
     *
     * @return array{0: array<int, string>, 1: int}
     */
    private function archivosQueFaltan(): array
    {
        $disco = (string) config('filesystems.disks.public.root');
        $rutas = [];

        if (Schema::hasTable('media')) {
            foreach (Media::query()->where('disk', 'public')->get() as $medio) {
                $rutas[] = $medio->getPathRelativeToRoot();
            }
        }

        if (Schema::hasTable('contenidos_sitio') && Schema::hasColumn('contenidos_sitio', 'ruta_medio')) {
            foreach (DB::table('contenidos_sitio')->whereNotNull('ruta_medio')->where('ruta_medio', '<>', '')->pluck('ruta_medio') as $ruta) {
                $rutas[] = (string) $ruta;
            }
        }

        $faltan = [];
        $delServidor = 0;

        foreach (array_unique($rutas) as $ruta) {
            $ruta = ltrim($ruta, '/');

            if (str_starts_with($ruta, 'servidor/')) {
                $delServidor++;

                continue;
            }

            if (! is_file($disco.'/'.$ruta)) {
                $faltan[] = $ruta;
            }
        }

        return [$faltan, $delServidor];
    }

    private function revisaLaUltimaTraida(): void
    {
        $marca = DescargaDelServidor::rutaDeLaMarca();
        $datos = is_file($marca) ? json_decode((string) file_get_contents($marca), true) : null;

        if (! is_array($datos) || empty($datos['descargado_en'])) {
            $this->warn('  [!!] Nunca se ha traído el contenido del servidor a esta máquina. Lo corregido en el panel');
            $this->warn('       del servidor se PERDERÁ al importar este .sql. Antes: panel del servidor →');
            $this->warn('       Superadmin → Descargar datos, y aquí  php artisan sitio:traer-servidor <archivo.zip>');

            return;
        }

        $this->line('  [ok] Último contenido traído del servidor: descargado el '.$datos['descargado_en']
            .' (traído aquí el '.($datos['traido_en'] ?? '?').').');
        $this->line('       Lo que se haya corregido en el panel del servidor DESPUÉS de esa fecha se perderá.');
    }

    private function ahora(): string
    {
        return now()->format('Y-m-d H:i');
    }
}
