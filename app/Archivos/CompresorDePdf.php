<?php

namespace App\Archivos;

use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Recomprime un PDF con Ghostscript, si Ghostscript está instalado.
 *
 * De dónde sale el peso de un PDF que llega al panel: casi siempre de un ESCANEO
 * — seis hojas fotografiadas a 600 ppp dentro de un contenedor PDF. Bajar esas
 * imágenes a 150 ppp (el perfil «ebook») deja el documento perfectamente legible
 * en pantalla y decente al imprimirlo, y le quita el 80–90 % del peso. El texto
 * vectorial no se toca: sigue siendo texto, seleccionable y buscable.
 *
 * ES OPCIONAL A PROPÓSITO. No hay ninguna librería de PHP que recomprima un PDF
 * de verdad, así que la alternativa a depender de un binario externo es no
 * comprimir PDF en absoluto. Si el binario no está:
 *
 *   · el PDF se guarda tal como llegó (el límite de ->maxSize() del formulario
 *     sigue siendo el que impide que entre algo desmedido),
 *   · queda una línea en el registro, UNA VEZ por petición, diciendo qué falta
 *     instalar.
 *
 * En Windows el binario se llama `gswin64c.exe`; en Linux y macOS, `gs`. La
 * lista de nombres a probar está en config/archivos.php.
 */
class CompresorDePdf
{
    /** Ruta del binario, resuelta una vez por petición. false = ya se buscó y no está. */
    private string|false|null $binario = null;

    /**
     * Comprime el archivo EN SU SITIO.
     *
     * @return bool true si el archivo quedó más ligero que como llegó.
     */
    public function comprimir(string $ruta, string $mime): bool
    {
        if ($mime !== 'application/pdf') {
            return false;
        }

        $config = config('archivos.pdf');
        $pesoOriginal = (int) filesize($ruta);

        if ($pesoOriginal < $config['minimo_kb'] * 1024) {
            return false;
        }

        $gs = $this->binario();

        if ($gs === false) {
            return false;
        }

        // La marca va antes de la extensión, no después: ver la nota de
        // CompresorDeImagenes sobre por qué eso importa.
        $temporal = Rutas::temporalJuntoA($ruta);

        try {
            $proceso = new Process([
                $gs,
                '-sDEVICE=pdfwrite',
                '-dCompatibilityLevel=1.5',
                '-dPDFSETTINGS=/'.$config['perfil'],
                // Sin interacción: sin esto, un PDF con contraseña deja el
                // proceso esperando una respuesta que nadie va a escribir.
                '-dNOPAUSE', '-dQUIET', '-dBATCH', '-dSAFER',
                '-sOutputFile='.$temporal,
                $ruta,
            ]);

            // Un escaneo grande tarda; un minuto es de sobra y evita que una
            // subida deje un proceso colgado para siempre.
            $proceso->setTimeout(60);
            $proceso->mustRun();
        } catch (ProcessFailedException|Throwable $e) {
            Rutas::borrar($temporal);

            Log::warning('No se pudo comprimir un PDF; se guarda tal cual.', [
                'ruta' => basename($ruta),
                'error' => $e->getMessage(),
            ]);

            return false;
        }

        // Un PDF que ya venía optimizado puede salir igual o peor. Gana el original.
        return Rutas::sustituirSiEsMasLigero($temporal, $ruta, $pesoOriginal);
    }

    /** ¿Hay Ghostscript en esta máquina? Se busca una sola vez por petición. */
    /**
     * ES ESTA MAQUINA CAPAZ DE COMPRIMIR PDF?
     *
     * Se expone en publico y como estatica para que el PANEL pueda decirlo en
     * el texto de ayuda del campo de subida. Sin esto, la ausencia de
     * Ghostscript solo se veia en el registro: alguien subia un PDF de 30 MB,
     * se guardaba de 30 MB y en la pantalla no pasaba nada.
     *
     * Se memoriza por peticion: buscar un binario en el PATH toca el disco, y
     * el panel pinta el mismo campo varias veces.
     */
    public static function disponible(): bool
    {
        static $memo = null;

        if ($memo !== null) {
            return $memo;
        }

        $buscador = new ExecutableFinder;

        foreach ((array) config('archivos.pdf.binarios') as $nombre) {
            if ($buscador->find($nombre) !== null) {
                return $memo = true;
            }
        }

        return $memo = false;
    }

    private function binario(): string|false
    {
        if ($this->binario !== null) {
            return $this->binario;
        }

        $buscador = new ExecutableFinder;

        foreach (config('archivos.pdf.binarios') as $nombre) {
            $ruta = $buscador->find($nombre);

            if ($ruta !== null) {
                return $this->binario = $ruta;
            }
        }

        Log::notice('Ghostscript no está instalado: los PDF se guardan sin comprimir. Para activarlo, instala Ghostscript y deja su binario en el PATH.');

        return $this->binario = false;
    }
}
