<?php

namespace App\Archivos;

use Filament\Forms\Components\BaseFileUpload;
use Illuminate\Support\Facades\Log;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;

/**
 * PUERTA ÚNICA DE LA COMPRESIÓN DE ARCHIVOS SUBIDOS (punto 5 del encargo de
 * la tercera ronda).
 *
 * Viene de disfrutacms, donde lleva funcionando desde agosto de 2026. Se trae
 * entera y con sus comentarios en vez de reescribirla: cada decisión de aquí es
 * el registro de un fallo que aquel proyecto ya pagó una vez.
 *
 * ─────────────────────────────────────────────────────────────────────────
 * DÓNDE SE ENGANCHA Y POR QUÉ AHÍ
 * ─────────────────────────────────────────────────────────────────────────
 * Una subida de Filament tiene dos tiempos:
 *
 *   1. El navegador manda el archivo y Livewire lo deja en el disco temporal
 *      (`livewire-tmp/`). El estado del campo pasa a ser un TemporaryUploadedFile.
 *   2. Más tarde —al guardar el formulario, o enseguida si el campo es reactivo—
 *      el componente MUEVE ese temporal a su carpeta definitiva (disco público
 *      o colección de medialibrary).
 *
 * La compresión se hace ENTRE LOS DOS, sobre el archivo temporal, reescribiéndolo
 * en su sitio. Así:
 *
 *   · lo que se mueve al destino ya es la versión ligera — no hay un momento en
 *     el que el original enorme llegue a la carpeta definitiva;
 *   · funciona igual para FileUpload y para SpatieMediaLibraryFileUpload, que
 *     guardan de maneras distintas pero parten del mismo temporal;
 *   · no hay que tocar ninguna de las dos rutas de guardado.
 *
 * El enganche es un `afterStateUpdated`, que Filament ACUMULA en el orden en
 * que se declara. Por eso el macro `->comprimir()` tiene que ir ANTES que
 * cualquier otro `afterStateUpdated` del campo: si fuera después, el archivo ya
 * se habría movido sin comprimir. En este proyecto el caso concreto es el campo
 * de imagen del editor de contenido, que trae el suyo para guardar el borrador.
 * Ver el comentario del macro en App\Providers\AppServiceProvider.
 *
 * ─────────────────────────────────────────────────────────────────────────
 * QUÉ NO ES
 * ─────────────────────────────────────────────────────────────────────────
 * NO es una medida de seguridad y no sustituye a ninguna. Quien decide QUÉ
 * puede entrar sigue siendo la lista blanca de tipos del formulario y la del
 * modelo, y el tamaño máximo lo sigue poniendo `->maxSize()`. Esto solo se
 * ocupa de que lo que ya se aceptó no ocupe cinco veces lo que necesita.
 */
class Compresor
{
    public function __construct(
        private CompresorDeImagenes $imagenes,
        private CompresorDePdf $pdf,
    ) {}

    /**
     * Comprime el archivo (o los archivos) que acaba(n) de dejarse en el campo.
     *
     * @param  mixed  $estado  Lo que Filament puso en el estado del campo: un
     *                         TemporaryUploadedFile, un array de ellos, o rutas
     *                         ya guardadas (que se ignoran).
     */
    public function comprimirEstado(mixed $estado): void
    {
        if (! config('archivos.comprimir')) {
            return;
        }

        foreach (is_array($estado) ? $estado : [$estado] as $archivo) {
            if ($archivo instanceof TemporaryUploadedFile) {
                $this->comprimirTemporal($archivo);
            }
        }
    }

    /**
     * Comprime un temporal de Livewire reescribiéndolo en su sitio.
     *
     * NUNCA LANZA: una subida no se puede caer por no haber podido ahorrar
     * espacio. Todo lo que salga mal acaba en el registro y el archivo se
     * guarda tal como llegó.
     */
    private function comprimirTemporal(TemporaryUploadedFile $archivo): void
    {
        try {
            $ruta = $archivo->getRealPath();

            // Con el disco temporal en un almacenamiento remoto (S3) no hay ruta
            // local que reescribir. Hoy no es el caso, pero el día que lo sea esto
            // debe callarse, no romperse.
            if (! is_string($ruta) || ! is_file($ruta) || ! is_writable($ruta)) {
                return;
            }

            $mime = (string) $archivo->getMimeType();
            $antes = (int) filesize($ruta);

            $comprimido = $this->imagenes->comprimir($ruta, $mime)
                || $this->pdf->comprimir($ruta, $mime);

            if ($comprimido) {
                // En el registro y no en pantalla: quien sube una foto no tiene
                // por qué enterarse de esto, y un aviso por archivo en una
                // galería de veinte sería ruido puro.
                Log::info('Archivo comprimido al subirse.', [
                    'archivo' => $archivo->getClientOriginalName(),
                    'antes_kb' => (int) round($antes / 1024),
                    'despues_kb' => (int) round((int) filesize($ruta) / 1024),
                ]);
            }
        } catch (Throwable $e) {
            Log::warning('Falló la compresión de un archivo subido; se guarda tal cual.', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Engancha la compresión a un campo de subida.
     *
     * Es lo que hace el macro `->comprimir()`; vive aquí para que la lógica no
     * quede escondida en un proveedor de servicios.
     */
    public static function engancharA(BaseFileUpload $campo): BaseFileUpload
    {
        return $campo->afterStateUpdated(
            fn (mixed $state) => app(self::class)->comprimirEstado($state)
        );
    }
}
