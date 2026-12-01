<?php

namespace App\Archivos;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use League\Flysystem\Config;
use League\Flysystem\DirectoryAttributes;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\UnableToCopyFile;
use League\Flysystem\UnableToDeleteDirectory;
use League\Flysystem\UnableToDeleteFile;
use League\Flysystem\UnableToMoveFile;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToRetrieveMetadata;
use League\Flysystem\UnableToWriteFile;
use League\Flysystem\Visibility;
use League\MimeTypeDetection\FinfoMimeTypeDetector;
use Throwable;

/**
 * UN DISCO DE LARAVEL CUYOS ARCHIVOS VIVEN EN LA TABLA `archivos` (2026-11-30).
 *
 * Es el disco `public` (config/filesystems.php, driver `base`, registrado en
 * AppServiceProvider). Todo lo que ya usaba Storage::disk('public') —el panel,
 * medialibrary, el carrusel, el contenido— sigue igual: solo cambia dónde
 * caen los bytes. Ver la migración 2026_11_30_000100_create_archivos_table.
 *
 * LAS CARPETAS NO EXISTEN: son el principio de la ruta (`9/portada.jpg` está
 * «en» la carpeta 9). Crear una no hace nada; borrarla borra lo que empieza así.
 *
 * TODO ES PÚBLICO: el sitio entero lo es, y no hay nada privado en este disco
 * (los temporales de las subidas van al disco `local`, config/livewire.php).
 */
class DiscoEnLaBase implements FilesystemAdapter
{
    public const TABLA = 'archivos';

    /** @param  string  $url  El principio de la dirección pública: /media, o /subcarpeta/media. */
    public function __construct(private string $url = '/media') {}

    /** La dirección pública de un archivo (la usa Storage::url()). */
    public function getUrl(string $path): string
    {
        $partes = array_map('rawurlencode', explode('/', self::limpia($path)));

        return rtrim($this->url, '/').'/'.implode('/', $partes);
    }

    public function fileExists(string $path): bool
    {
        return $this->tabla()->where('ruta', self::limpia($path))->exists();
    }

    public function directoryExists(string $path): bool
    {
        $prefijo = self::prefijo($path);

        return $prefijo === '' || $this->bajo($prefijo)->exists();
    }

    public function write(string $path, string $contents, Config $config): void
    {
        $ruta = self::limpia($path);

        try {
            $tipo = $config->get('mimetype')
                ?? $config->get('ContentType')
                ?? (new FinfoMimeTypeDetector)->detectMimeType($ruta, $contents)
                ?? 'application/octet-stream';
            $ahora = now();

            $this->tabla()->upsert(
                [[
                    'ruta' => $ruta,
                    'tipo' => mb_substr((string) $tipo, 0, 150),
                    'peso' => strlen($contents),
                    'contenido' => base64_encode($contents),
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]],
                ['ruta'],
                ['tipo', 'peso', 'contenido', 'updated_at'],
            );
        } catch (Throwable $e) {
            throw UnableToWriteFile::atLocation($path, $e->getMessage(), $e);
        }
    }

    /** @param  resource  $contents */
    public function writeStream(string $path, $contents, Config $config): void
    {
        $this->write($path, (string) stream_get_contents($contents), $config);
    }

    public function read(string $path): string
    {
        $contenido = $this->tabla()->where('ruta', self::limpia($path))->value('contenido');

        if ($contenido === null) {
            throw UnableToReadFile::fromLocation($path, 'No está en la tabla archivos.');
        }

        return (string) base64_decode((string) $contenido);
    }

    /** @return resource */
    public function readStream(string $path)
    {
        $flujo = fopen('php://temp', 'w+b');
        fwrite($flujo, $this->read($path));
        rewind($flujo);

        return $flujo;
    }

    public function delete(string $path): void
    {
        try {
            $this->tabla()->where('ruta', self::limpia($path))->delete();
        } catch (Throwable $e) {
            throw UnableToDeleteFile::atLocation($path, $e->getMessage(), $e);
        }
    }

    public function deleteDirectory(string $path): void
    {
        $prefijo = self::prefijo($path);

        try {
            ($prefijo === '' ? $this->tabla() : $this->bajo($prefijo))->delete();
        } catch (Throwable $e) {
            throw UnableToDeleteDirectory::atLocation($path, $e->getMessage(), $e);
        }
    }

    /** Las carpetas no existen por sí solas: no hay nada que crear. */
    public function createDirectory(string $path, Config $config): void {}

    /** Todo es público: no hay visibilidad que cambiar. */
    public function setVisibility(string $path, string $visibility): void {}

    public function visibility(string $path): FileAttributes
    {
        return new FileAttributes($path, null, Visibility::PUBLIC);
    }

    public function mimeType(string $path): FileAttributes
    {
        $fila = $this->datosDe($path) ?? throw UnableToRetrieveMetadata::mimeType($path, 'No está en la tabla archivos.');

        return new FileAttributes($path, null, null, null, (string) $fila->tipo);
    }

    public function lastModified(string $path): FileAttributes
    {
        $fila = $this->datosDe($path) ?? throw UnableToRetrieveMetadata::lastModified($path, 'No está en la tabla archivos.');

        return new FileAttributes($path, null, null, strtotime((string) $fila->updated_at) ?: null);
    }

    public function fileSize(string $path): FileAttributes
    {
        $fila = $this->datosDe($path) ?? throw UnableToRetrieveMetadata::fileSize($path, 'No está en la tabla archivos.');

        return new FileAttributes($path, (int) $fila->peso);
    }

    /**
     * Lo que hay «en» una carpeta: los archivos y, como carpetas, los tramos
     * intermedios de sus rutas. Con $deep, todo lo de debajo.
     *
     * @return iterable<FileAttributes|DirectoryAttributes>
     */
    public function listContents(string $path, bool $deep): iterable
    {
        $prefijo = self::prefijo($path);
        $consulta = $prefijo === '' ? $this->tabla() : $this->bajo($prefijo);
        $carpetas = [];

        foreach ($consulta->orderBy('ruta')->get(['ruta', 'tipo', 'peso', 'updated_at']) as $fila) {
            $ruta = (string) $fila->ruta;
            $resto = substr($ruta, strlen($prefijo));
            $tramos = explode('/', $resto);
            array_pop($tramos);

            // Las carpetas intermedias (sin repetir).
            $acumulada = rtrim($prefijo, '/');

            foreach ($tramos as $i => $tramo) {
                $acumulada = ltrim($acumulada.'/'.$tramo, '/');

                if (! $deep && $i > 0) {
                    break;
                }

                if (! isset($carpetas[$acumulada])) {
                    $carpetas[$acumulada] = true;
                    yield new DirectoryAttributes($acumulada);
                }
            }

            if ($deep || $tramos === []) {
                yield new FileAttributes($ruta, (int) $fila->peso, Visibility::PUBLIC, strtotime((string) $fila->updated_at) ?: null, (string) $fila->tipo);
            }
        }
    }

    public function move(string $source, string $destination, Config $config): void
    {
        try {
            $origen = self::limpia($source);
            $destino = self::limpia($destination);

            if ($origen === $destino) {
                return;
            }

            DB::transaction(function () use ($origen, $destino): void {
                $this->tabla()->where('ruta', $destino)->delete();
                $this->tabla()->where('ruta', $origen)->update(['ruta' => $destino, 'updated_at' => now()]);
            });
        } catch (Throwable $e) {
            throw UnableToMoveFile::fromLocationTo($source, $destination, $e);
        }
    }

    public function copy(string $source, string $destination, Config $config): void
    {
        try {
            $this->write($destination, $this->read($source), new Config(['mimetype' => $this->mimeType($source)->mimeType()]));
        } catch (Throwable $e) {
            throw UnableToCopyFile::fromLocationTo($source, $destination, $e);
        }
    }

    private function tabla(): Builder
    {
        return DB::table(self::TABLA);
    }

    /** Las filas cuya ruta empieza por $prefijo (sin LIKE: una ruta puede llevar «_» o «%»). */
    private function bajo(string $prefijo): Builder
    {
        return $this->tabla()->whereRaw('substr(ruta, 1, ?) = ?', [mb_strlen($prefijo), $prefijo]);
    }

    private function datosDe(string $path): ?object
    {
        return $this->tabla()->where('ruta', self::limpia($path))->first(['tipo', 'peso', 'updated_at']);
    }

    private static function limpia(string $ruta): string
    {
        return trim(str_replace('\\', '/', $ruta), '/');
    }

    /** «carrusel» → «carrusel/»; la raíz → «». */
    private static function prefijo(string $carpeta): string
    {
        $carpeta = self::limpia($carpeta);

        return $carpeta === '' ? '' : $carpeta.'/';
    }
}
