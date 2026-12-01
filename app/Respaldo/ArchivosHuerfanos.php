<?php

namespace App\Respaldo;

use App\Console\Commands\RespaldarContenido;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

/**
 * LOS ARCHIVOS DE public/media QUE YA NADIE USA (2026-11-18).
 *
 * Que borrar una ficha (una noticia, una imagen del carrusel) borre también lo
 * suyo, sin dejar basura, y que no se cuele nada al servidor.
 *
 * ─────────────────────────────────────────────────────────────────────────
 * DÓNDE VIVE CADA ARCHIVO Y QUIÉN LO BORRA
 * ─────────────────────────────────────────────────────────────────────────
 *   <id>/archivo, <id>/conversions/…   las portadas, retratos y documentos
 *                                       (Spatie). Los borra Spatie al borrar
 *                                       la ficha… pero SOLO los suyos: si en
 *                                       la carpeta hay algo más, la carpeta se
 *                                       queda. Así sobrevivieron 10/retrato.jpg
 *                                       y 11/muestra.pdf, de unas pruebas.
 *   publicaciones/<ULID>.png            las imágenes de los BLOQUES del cuerpo
 *                                       (ImagenBloque). Nadie las borraba.
 *   contenido/<ULID>.jpg                las imágenes de «Contenido del sitio».
 *                                       Al cambiar una, la vieja se quedaba.
 *   servidor/…                          lo subido en el panel del servidor.
 *                                       NO SE TOCA desde aquí: es de allá y git
 *                                       no lo lleva.
 *
 * ─────────────────────────────────────────────────────────────────────────
 * CÓMO SE SABE QUE UN ARCHIVO «NO LO USA NADIE»
 * ─────────────────────────────────────────────────────────────────────────
 * Las carpetas <id>/: por la tabla `media`. Sin fila con ese id, todo lo de la
 * carpeta sobra; con fila, sobra lo que no sea su archivo, sus conversiones o
 * sus imágenes adaptables.
 *
 * Lo demás: por su NOMBRE. Cada subida lleva un nombre único (un ULID de 26
 * caracteres), así que basta buscarlo en TODAS las filas de las tablas de
 * contenido (las de RespaldarContenido::TABLAS) y en las plantillas y hojas del
 * módulo. No importa cómo lo guarde cada campo —`publicaciones\/X.png` dentro
 * de un bloque, `contenido/X.jpg` en una columna—: el nombre es el mismo.
 *
 * TRABAJA SOBRE EL DISCO `public` y no sobre la carpeta a mano: en las pruebas
 * ese disco es una carpeta temporal (tests/TestCase.php).
 *
 * LO USAN: el borrado de cada ficha (Models\Concerns\BorraSusArchivos), el
 * aviso de «Borrar» del panel (CamposDeFicha::avisoAlBorrar), el comando
 * `sitio:limpiar-medios` y la revisión de `sitio:servidor`.
 */
class ArchivosHuerfanos
{
    /** Carpetas de primer nivel que nunca se miran. */
    public const INTOCABLES = [RutaDeMedios::CARPETA_DEL_SERVIDOR, 'livewire-tmp'];

    /**
     * Un nombre más corto que esto no se busca por nombre al borrar una ficha:
     * «portada.jpg» podría salir en cualquier texto. Los generados son ULID.
     */
    private const NOMBRE_MINIMO = 20;

    public static function disco(): Filesystem
    {
        return Storage::disk('public');
    }

    /**
     * Todo lo que sobra, como rutas relativas al disco, en orden.
     *
     * @return array<int, string>
     */
    public static function busca(): array
    {
        $disco = self::disco();
        $medios = self::medios();
        $corpus = null;
        $sobran = [];

        foreach ($disco->allFiles() as $ruta) {
            $ruta = str_replace('\\', '/', $ruta);
            $partes = explode('/', $ruta);

            // Lo de la raíz que no es contenido (.gitignore, .htaccess) y las
            // carpetas que no son de esta máquina.
            if (count($partes) === 1 && str_starts_with($ruta, '.')) {
                continue;
            }

            if (in_array($partes[0], self::INTOCABLES, true)) {
                continue;
            }

            if (ctype_digit($partes[0])) {
                if (! self::esDeSuMedio($medios[(int) $partes[0]] ?? null, implode('/', array_slice($partes, 1)))) {
                    $sobran[] = $ruta;
                }

                continue;
            }

            $corpus ??= self::corpus();

            if (! str_contains($corpus, basename($ruta))) {
                $sobran[] = $ruta;
            }
        }

        sort($sobran);

        return $sobran;
    }

    /**
     * Borra esas rutas y las carpetas <id>/ que queden vacías. Devuelve
     * cuántos archivos borró.
     *
     * @param  array<int, string>  $rutas
     */
    public static function borra(array $rutas): int
    {
        $disco = self::disco();
        $borrados = 0;

        foreach ($rutas as $ruta) {
            if ($disco->exists($ruta) && $disco->delete($ruta)) {
                $borrados++;
            }
        }

        self::quitaCarpetasVacias();

        return $borrados;
    }

    /**
     * Las imágenes del cuerpo (bloques) que usa esta ficha y NADIE MÁS.
     *
     * Con la ficha todavía en la base, «nadie más» quiere decir que el nombre
     * no sale en el resto de filas más veces que en la suya. Con la ficha ya
     * borrada (el evento `deleted`), que no sale en ninguna.
     *
     * Las portadas, retratos y documentos (Spatie) no están aquí: ésos los
     * borra Spatie, y el aviso del panel los cuenta aparte.
     *
     * @return array<int, string>
     */
    public static function exclusivosDe(Model $ficha, bool $yaBorrada = false): array
    {
        $suyo = self::texto($ficha->getAttributes());
        $candidatos = [];

        foreach (self::disco()->allFiles() as $ruta) {
            $ruta = str_replace('\\', '/', $ruta);
            $partes = explode('/', $ruta);
            $nombre = basename($ruta);

            // Solo lo que se guarda por nombre: fuera las carpetas de Spatie
            // (también las de servidor/<id>/) y los nombres cortos.
            $deSpatie = ctype_digit($partes[0])
                || ($partes[0] === RutaDeMedios::CARPETA_DEL_SERVIDOR && ctype_digit($partes[1] ?? ''));

            if ($deSpatie || $partes[0] === 'livewire-tmp' || mb_strlen($nombre) < self::NOMBRE_MINIMO) {
                continue;
            }

            if (str_contains($suyo, $nombre)) {
                $candidatos[$ruta] = $nombre;
            }
        }

        if ($candidatos === []) {
            return [];
        }

        $corpus = self::corpus();
        $exclusivos = [];

        foreach ($candidatos as $ruta => $nombre) {
            // Ya borrada, su fila no está en el corpus: cualquier aparición es
            // de otra ficha. Todavía en la base, las suyas cuentan dentro.
            $deOtros = $yaBorrada
                ? substr_count($corpus, $nombre)
                : substr_count($corpus, $nombre) - substr_count($suyo, $nombre);

            if ($deOtros <= 0) {
                $exclusivos[] = $ruta;
            }
        }

        return $exclusivos;
    }

    /**
     * Lo que hace el borrado de una ficha (BorraSusArchivos): sus imágenes del
     * cuerpo que ya nadie usa. NUNCA hace fallar el borrado: si algo sale mal
     * se anota en el registro y la ficha se borra igual.
     */
    public static function borraLosDe(Model $ficha): int
    {
        try {
            return self::borra(self::exclusivosDe($ficha, yaBorrada: true));
        } catch (Throwable $error) {
            report($error);

            return 0;
        }
    }

    /**
     * El texto donde se buscan los nombres: todas las filas de las tablas de
     * contenido (menos `media`, que se mira por id) y las plantillas y hojas
     * del módulo, por si alguna nombra un archivo a mano.
     */
    public static function corpus(): string
    {
        $partes = [];

        foreach (RespaldarContenido::TABLAS as $tabla) {
            // `archivos` son los propios archivos (su contenido en base64): no
            // es texto donde buscar nombres, y se nombraría a sí mismo.
            if (in_array($tabla, ['media', 'archivos'], true) || ! Schema::hasTable($tabla)) {
                continue;
            }

            foreach (DB::table($tabla)->cursor() as $fila) {
                $partes[] = self::texto((array) $fila);
            }
        }

        foreach (['modules/casadelpueblo/resources', 'modules/casadelpueblo/public', 'modules/casadelpueblo/src', 'resources/views'] as $carpeta) {
            if (! is_dir(base_path($carpeta))) {
                continue;
            }

            foreach (File::allFiles(base_path($carpeta)) as $archivo) {
                if (in_array($archivo->getExtension(), ['php', 'css', 'js', 'json', 'html'], true)) {
                    $partes[] = (string) file_get_contents($archivo->getPathname());
                }
            }
        }

        return implode("\n", $partes);
    }

    /**
     * Las filas de `media` del disco `public` que viven en <id>/ (no en
     * servidor/<id>/), por id.
     *
     * @return array<int, Media>
     */
    private static function medios(): array
    {
        if (! Schema::hasTable('media')) {
            return [];
        }

        $medios = [];

        foreach (Media::query()->where('disk', 'public')->get() as $medio) {
            if ($medio->getCustomProperty('origen') !== RutaDeMedios::ORIGEN_SERVIDOR) {
                $medios[(int) $medio->getKey()] = $medio;
            }
        }

        return $medios;
    }

    /** ¿Esta ruta (dentro de <id>/) es el archivo de su fila o algo derivado? */
    private static function esDeSuMedio(?Media $medio, string $resto): bool
    {
        if ($medio === null) {
            return false;
        }

        $base = pathinfo((string) $medio->file_name, PATHINFO_FILENAME);

        return $resto === $medio->file_name
            || str_starts_with($resto, 'conversions/'.$base.'-')
            || str_starts_with($resto, 'responsive-images/');
    }

    /** Las carpetas <id>/ (y sus subcarpetas) sin ningún archivo dentro. */
    private static function quitaCarpetasVacias(): void
    {
        $disco = self::disco();

        foreach ($disco->directories() as $carpeta) {
            $carpeta = str_replace('\\', '/', $carpeta);

            if (ctype_digit($carpeta) && $disco->allFiles($carpeta) === []) {
                $disco->deleteDirectory($carpeta);
            }
        }
    }

    /** @param  array<string, mixed>  $columnas */
    private static function texto(array $columnas): string
    {
        return (string) json_encode($columnas, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
    }
}
