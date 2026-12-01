<?php

namespace App\Respaldo;

use App\Console\Commands\RespaldarContenido;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Phar;
use PharData;
use RuntimeException;
use ZipArchive;

/**
 * El viaje de VUELTA de la base: del servidor a la máquina de desarrollo
 * (octubre de 2026).
 *
 * POR QUÉ EXISTE. El panel del servidor sirve para hacer correcciones
 * pequeñas directamente en el servidor —un texto, una imagen— y ahí también se
 * acumula lo que solo nace allí: los Solicitudes del formulario y, más adelante,
 * cualquier tabla de métricas. Pero el despliegue (`sitio:servidor`) SUSTITUYE
 * las tablas de contenido del servidor por las de la máquina de desarrollo. Sin
 * un camino de vuelta, cada despliegue se llevaría por delante lo corregido en
 * el servidor.
 *
 * EL CICLO COMPLETO, QUE ES EL QUE EVITA PERDER NADA:
 *
 *   1. Servidor: panel → Superadmin → Descargar datos → un .zip al
 *      ordenador de quien lo pide (NUNCA se queda guardado en el servidor:
 *      se borra al terminar de bajar).
 *   2. Desarrollo: `php artisan sitio:traer-servidor archivo.zip` → la base
 *      local queda con el contenido del servidor, y los archivos subidos allá
 *      se copian a public/media/servidor.
 *   3. Desarrollo: los cambios nuevos, `sitio:servidor`, push.
 *   4. Servidor: `git pull` + importar el .sql. Ya lleva lo corregido en 1.
 *
 * QUÉ LLEVA EL .zip
 *   datos.sql        SOLO DATOS: «DELETE FROM» + «INSERT» con las columnas
 *                    nombradas, de todas las tablas que no son de sistema. No
 *                    trae estructura, así que entra en una base local que vaya
 *                    una migración por delante sin deshacerla.
 *   media/servidor/  Los archivos subidos EN EL SERVIDOR (ver RutaDeMedios).
 *                    Los subidos en desarrollo ya viajan en git.
 *   manifiesto.json  Fecha, origen y cuántas filas trae cada tabla.
 *   LEEME.txt        Qué es y cómo se usa, para quien lo encuentre en Descargas.
 *
 * QUÉ NO LLEVA NUNCA: `users` (contraseñas), sesiones, caché, colas ni
 * `migrations`. Y `solicitudes` SOLO si quien descarga lo marca a propósito: son
 * datos personales de terceros (LFPDPPP) y salen del servidor al disco de una
 * persona concreta, que pasa a ser responsable de ellos.
 */
class DescargaDelServidor
{
    /**
     * Tablas que no se bajan nunca: son del funcionamiento de cada instalación,
     * no información.
     *
     * @var array<int, string>
     */
    public const DE_SISTEMA = [
        'users',
        'password_reset_tokens',
        'sessions',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
        'migrations',
    ];

    /** Las de datos personales: solo con permiso expreso. */
    public const PERSONALES = ['solicitudes'];

    /** La versión del formato del .zip. Sube si deja de poder leerse igual. */
    public const FORMATO = 1;

    /** La primera línea de todo datos.sql: la firma que busca sitio:traer-servidor. */
    public const FIRMA_SQL = '-- La Casa del Pueblo — datos descargados del servidor el';

    /** Los .zip viven aquí solo mientras se bajan. */
    public static function carpetaTemporal(): string
    {
        return storage_path('app/private/descargas');
    }

    /** Dónde apunta `sitio:traer-servidor` qué se trajo y cuándo. */
    public static function rutaDeLaMarca(): string
    {
        return storage_path('app/private/ultima-traida-del-servidor.json');
    }

    /** Lo subido en el panel del servidor, dentro del disco público. */
    public static function carpetaDeSubidasDelServidor(): string
    {
        return rtrim((string) config('filesystems.disks.public.root'), '/\\').DIRECTORY_SEPARATOR.RutaDeMedios::CARPETA_DEL_SERVIDOR;
    }

    /**
     * ¿Se puede armar el .zip? Con la extensión zip de PHP, o —si el servidor
     * no la tiene— con PharData, que viene DENTRO de PHP (2026-10-26). Solo si
     * no hay ninguna de las dos queda la descarga de «solo datos (.sql)».
     */
    public static function disponible(): bool
    {
        return class_exists(ZipArchive::class) || class_exists(PharData::class);
    }

    /**
     * Las tablas que entran en la descarga, con cuántas filas tiene cada una.
     *
     * @return array<string, int>
     */
    public static function tablas(bool $conPersonales): array
    {
        $fuera = array_merge(self::DE_SISTEMA, $conPersonales ? [] : self::PERSONALES);
        $tablas = [];

        foreach (EscritorSql::tablasDeLaBase() as $tabla) {
            if (! in_array($tabla, $fuera, true)) {
                $tablas[$tabla] = (int) DB::table($tabla)->count();
            }
        }

        return $tablas;
    }

    /**
     * Arma el .zip y devuelve su nombre (dentro de carpetaTemporal()).
     */
    public function generar(bool $conPersonales): string
    {
        if (! self::disponible()) {
            throw new RuntimeException('Este servidor no puede armar archivos .zip. Usa «Solo los datos (.sql)».');
        }

        $carpeta = $this->preparaCarpeta();
        $marca = now()->format('Ymd-His');
        $nombre = 'casadelpueblo-servidor-'.$marca.'.zip';
        $rutaZip = $carpeta.DIRECTORY_SEPARATOR.$nombre;
        $rutaSql = $carpeta.DIRECTORY_SEPARATOR.'datos-'.$marca.'-'.Str::random(6).'.sql';

        $tablas = self::tablas($conPersonales);
        $this->escribeDatos($rutaSql, array_keys($tablas), $conPersonales);

        $archivo = $this->abreArchivo($rutaZip);

        $archivo['archivo']($rutaSql, 'datos.sql');
        $archivos = $this->agregaSubidasDelServidor($archivo['archivo']);

        $archivo['texto']('manifiesto.json', (string) json_encode([
            'formato' => self::FORMATO,
            'descargado_en' => now()->toDateTimeString(),
            'desde' => (string) config('app.url'),
            'entorno' => (string) config('app.env'),
            'zona' => (string) config('app.timezone'),
            'con_solicitudes' => $conPersonales,
            'tablas' => $tablas,
            'archivos' => $archivos,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        $archivo['texto']('LEEME.txt', $this->leeme($conPersonales));
        $archivo['cierra']();

        File::delete($rutaSql);

        return $nombre;
    }

    /**
     * SOLO LOS DATOS, en un .sql suelto (2026-10-26): «¿no es posible que se
     * guarden los datos en un .sql?». Sí, y sin necesitar zip: es el mismo
     * datos.sql del .zip, con lo que diría el manifiesto escrito en sus
     * primeras líneas. NO LLEVA LAS IMÁGENES subidas en el servidor (un .sql
     * no puede llevar archivos): para esas está el .zip.
     *
     * Se carga igual: `php artisan sitio:traer-servidor archivo.sql`.
     */
    public function generarSoloDatos(bool $conPersonales): string
    {
        $carpeta = $this->preparaCarpeta();
        $nombre = 'casadelpueblo-servidor-'.now()->format('Ymd-His').'.sql';

        $tablas = self::tablas($conPersonales);
        $this->escribeDatos($carpeta.DIRECTORY_SEPARATOR.$nombre, array_keys($tablas), $conPersonales);

        return $nombre;
    }

    private function preparaCarpeta(): string
    {
        $carpeta = self::carpetaTemporal();
        File::ensureDirectoryExists($carpeta);
        $this->limpiaLasViejas($carpeta);

        return $carpeta;
    }

    /**
     * El .zip, con la extensión zip si está y si no con PharData (que viene con
     * PHP y escribe .zip sin ella). Devuelve tres funciones: agregar un
     * archivo, agregar un texto y cerrar, para que el resto no sepa cuál se
     * usó.
     *
     * @return array{archivo: \Closure(string, string): void, texto: \Closure(string, string): void, cierra: \Closure(): void}
     */
    private function abreArchivo(string $ruta): array
    {
        if (class_exists(ZipArchive::class)) {
            $zip = new ZipArchive;

            if ($zip->open($ruta, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('No se pudo crear el archivo .zip en '.dirname($ruta));
            }

            return [
                'archivo' => static function (string $origen, string $nombre) use ($zip): void {
                    $zip->addFile($origen, $nombre);
                },
                'texto' => static function (string $nombre, string $contenido) use ($zip): void {
                    $zip->addFromString($nombre, $contenido);
                },
                'cierra' => static function () use ($zip): void {
                    $zip->close();
                },
            ];
        }

        $phar = new PharData($ruta, 0, null, Phar::ZIP);

        return [
            'archivo' => static function (string $origen, string $nombre) use ($phar): void {
                $phar->addFile($origen, $nombre);
            },
            'texto' => static function (string $nombre, string $contenido) use ($phar): void {
                $phar->addFromString($nombre, $contenido);
            },
            'cierra' => static function (): void {},
        ];
    }

    /**
     * @param  array<int, string>  $tablas
     */
    private function escribeDatos(string $ruta, array $tablas, bool $conPersonales): void
    {
        $archivo = fopen($ruta, 'wb');
        $sql = new EscritorSql($archivo);

        // La primera línea es la firma que comprueba `sitio:traer-servidor`, y
        // las tres siguientes, lo que diría el manifiesto de un .zip.
        $sql->escribe(self::FIRMA_SQL.' '.now()->format('Y-m-d H:i')."\n");
        $sql->escribe('-- descargado_en: '.now()->toDateTimeString()."\n");
        $sql->escribe('-- desde: '.config('app.url')."\n");
        $sql->escribe('-- con_solicitudes: '.($conPersonales ? 'si' : 'no')."\n");
        $sql->escribe("-- SOLO DATOS: vacía cada tabla y la vuelve a llenar. No toca la estructura.\n");
        $sql->escribe("-- Se carga con  php artisan sitio:traer-servidor archivo  (o importándolo a mano en la base local).\n\n");
        $sql->escribe("SET client_encoding = 'UTF8';\n");

        /*
         * POSTGRESQL (2026-11-30): las claves ajenas no se pueden apagar sin
         * ser superusuario. Así que se vacía al revés (las que cuelgan de otra,
         * primero) y se llena al derecho, en el orden de RespaldarContenido::
         * TABLAS; las demás (solicitudes…) no cuelgan de nadie y van al final.
         * `creado_por` apunta a `users`, que no viaja: va vacío.
         */
        $orden = array_values(array_unique(array_merge(
            array_values(array_intersect(RespaldarContenido::TABLAS, $tablas)),
            $tablas,
        )));

        foreach (array_reverse($orden) as $tabla) {
            $sql->escribe('DELETE FROM '.EscritorSql::nombre($tabla).";\n");
        }

        foreach ($orden as $tabla) {
            $sql->escribe("\n-- {$tabla}\n");
            $sql->filasDe($tabla, null, $tabla === 'publicaciones' ? ['creado_por'] : []);
            $sql->contadorDe($tabla);
        }

        fclose($archivo);
    }

    /**
     * @param  \Closure(string, string): void  $agrega
     */
    private function agregaSubidasDelServidor(\Closure $agrega): int
    {
        $origen = self::carpetaDeSubidasDelServidor();

        if (! File::isDirectory($origen)) {
            return 0;
        }

        $cuantos = 0;

        foreach (File::allFiles($origen) as $archivo) {
            $relativa = str_replace('\\', '/', $archivo->getRelativePathname());

            // Los temporales de Livewire no son contenido de nadie.
            if (str_starts_with($relativa, 'livewire-tmp/')) {
                continue;
            }

            $agrega($archivo->getPathname(), 'media/'.RutaDeMedios::CARPETA_DEL_SERVIDOR.'/'.$relativa);
            $cuantos++;
        }

        return $cuantos;
    }

    /** Un .zip que se quedó a medias (descarga cancelada) no vive más de una hora. */
    private function limpiaLasViejas(string $carpeta): void
    {
        foreach (File::files($carpeta) as $archivo) {
            if ($archivo->getMTime() < time() - 3600) {
                File::delete($archivo->getPathname());
            }
        }
    }

    private function leeme(bool $conPersonales): string
    {
        $aviso = $conPersonales
            ? "ESTE ARCHIVO LLEVA DATOS PERSONALES (la tabla solicitudes). Guárdalo en un equipo con\ncontraseña, no lo compartas ni lo subas a git, y bórralo cuando ya no lo necesites.\n\n"
            : "No lleva datos personales: se descargó sin la tabla solicitudes.\n\n";

        return "La Casa del Pueblo — datos descargados del servidor (".now()->format('Y-m-d H:i').")\n"
            ."==========================================================================\n\n"
            .$aviso
            ."QUÉ ES: el contenido del sitio tal como está en el servidor (textos, datos de la Casa,\n"
            ."noticias y actividades, carrusel, imágenes subidas allá) y, si se marcó, las solicitudes.\n\n"
            ."CÓMO SE USA, en la máquina de desarrollo, desde la carpeta del proyecto:\n\n"
            ."    php artisan sitio:traer-servidor ruta/a/este-archivo.zip\n\n"
            ."Antes de cargar guarda un respaldo de lo que había en esa máquina. Después, el sitio local\n"
            ."enseña lo mismo que el servidor, y el siguiente  php artisan sitio:servidor  ya lleva\n"
            ."de vuelta lo que se corrigió en el panel del servidor.\n";
    }
}
