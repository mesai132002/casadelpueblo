<?php

namespace App\Console\Commands;

use App\Archivos\LimiteDeSubida;
use App\Archivos\Memoria;
use Illuminate\Console\Command;
use Symfony\Component\Process\ExecutableFinder;

/**
 * Dice qué puede y qué no puede comprimir esta máquina, y qué falta instalar.
 *
 * ─────────────────────────────────────────────────────────────────────────
 * POR QUÉ HACE FALTA UN COMANDO PARA ESTO
 * ─────────────────────────────────────────────────────────────────────────
 * La compresión NUNCA LANZA: si falta una extensión de PHP o el binario de
 * Ghostscript, el archivo se guarda tal como llegó y queda una línea en el
 * registro. Es la decisión correcta —una subida no se puede caer por no haber
 * podido ahorrar espacio— pero tiene un efecto secundario feo: **quien
 * administra no se entera nunca**. Sube un PDF de 30 MB, se guarda de 30 MB, y
 * en la pantalla no pasa nada.
 *
 * Este comando es la respuesta a «¿por qué mis PDF siguen pesando lo mismo?».
 * Se corre una vez al montar una máquina y cuando algo no cuadra.
 *
 * LO QUE NO ES: no comprime nada ni cambia nada. Solo mira y cuenta.
 */
class ComprobarArchivos extends Command
{
    protected $signature = 'archivos:comprobar';

    protected $description = 'Dice si esta máquina puede comprimir imágenes y PDF, y qué falta instalar';

    public function handle(): int
    {
        $this->newLine();
        $this->line('<options=bold>Compresión de archivos subidos desde el panel</>');
        $this->newLine();

        $todoBien = true;

        /* ------------------------------------------------ el interruptor */
        if (! config('archivos.comprimir')) {
            $this->warn('  ✗ La compresión está APAGADA (ARCHIVOS_COMPRIMIR=false en el .env).');
            $this->line('    Todo lo que se suba se guardará tal como llegue.');
            $this->newLine();
            $todoBien = false;
        } else {
            $this->info('  ✓ La compresión está encendida.');
        }

        /* ------------------------------------------------------ imágenes */
        $imagick = extension_loaded('imagick');
        $gd = extension_loaded('gd');

        if ($imagick) {
            $this->info('  ✓ Imágenes: la extensión Imagick está instalada (la mejor opción).');
            $this->line('    No descomprime la imagen entera en RAM, así que el límite de memoria');
            $this->line('    de más abajo casi no importa.');
        } elseif ($gd) {
            $this->info('  ✓ Imágenes: la extensión GD está instalada.');
            $this->line('    Funciona, pero descomprime la imagen entera en memoria (4 bytes por');
            $this->line('    píxel, y hacen falta dos copias). Con Imagick esto dejaría de ser un');
            $this->line('    problema.');
        } else {
            $this->error('  ✗ Imágenes: NO hay ni Imagick ni GD. No se comprime ninguna imagen.');
            $this->line('    Instala una de las dos en el php.ini del servidor.');
            $todoBien = false;
        }

        /* -------------------------------------------------------- memoria */
        $limite = (string) ini_get('memory_limit');
        $bytes = Memoria::enBytes($limite);
        $objetivo = Memoria::enBytes((string) config('archivos.imagenes.memoria'));

        if ($bytes <= 0) {
            $this->info('  ✓ Memoria: sin límite.');
        } elseif ($bytes >= $objetivo || $imagick) {
            $this->info('  ✓ Memoria: '.$limite.'.');
        } else {
            $this->warn('  ! Memoria: '.$limite.', y la compresión pide '.config('archivos.imagenes.memoria').'.');
            $this->line('    Se sube sola mientras dura cada compresión, pero hay servidores donde');
            $this->line('    ini_set no puede tocarla. Si ves en el registro «demasiado grande para');
            $this->line('    abrirla», sube memory_limit en el php.ini o instala Imagick.');
        }

        /* ------------------------------------------------------------ PDF */
        $buscador = new ExecutableFinder;
        $gs = null;

        foreach ((array) config('archivos.pdf.binarios') as $nombre) {
            $gs = $buscador->find($nombre);

            if ($gs !== null) {
                break;
            }
        }

        if ($gs !== null) {
            $this->info('  ✓ PDF: Ghostscript encontrado en '.$gs);
            $this->line('    Perfil «'.config('archivos.pdf.perfil').'», a partir de '.config('archivos.pdf.minimo_kb').' KB.');
        } else {
            $this->warn('  ! PDF: Ghostscript NO está instalado. Los PDF se guardan sin comprimir.');
            $this->newLine();
            $this->line('    <options=bold>Es lo único que falta para que la compresión de PDF funcione.</>');
            $this->line('    No hay ninguna librería de PHP que recomprima un PDF de verdad: el peso');
            $this->line('    de un PDF viene de las imágenes escaneadas dentro, y bajarlas de 600 a');
            $this->line('    150 ppp es lo que le quita el 80-90 %. Eso solo lo hace Ghostscript.');
            $this->newLine();
            $this->line('    <options=bold>Windows</>  Descarga el instalador de ghostscript.com,');
            $this->line('                instálalo y añade su carpeta bin al PATH. El binario se');
            $this->line('                llama gswin64c.exe. Después, reinicia Herd.');
            $this->line('    <options=bold>Linux</>    sudo apt install ghostscript');
            $this->line('    <options=bold>macOS</>    brew install ghostscript');
            $this->newLine();
            $this->line('    Mientras tanto todo funciona: los PDF simplemente ocupan lo que ocupan.');
            $todoBien = false;
        }

        /*
         * ─────────────────────────────────────────────────────────
         * EL TOPE DE SUBIDA. Se añadió después de un fallo real: un PNG de 3 MB
         * daba «Error durante la subida, validation.uploaded» y el mismo dibujo
         * en JPG entraba sin problema, así que parecía cosa del formato.
         *
         * No lo era: `upload_max_filesize` estaba en 2 MB y PHP descartaba el
         * archivo ANTES de que Laravel llegara a validarlo. El formulario ya se
         * adapta solo (ver App\Archivos\LimiteDeSubida), pero conviene poder
         * mirar el número sin abrir un php.ini.
         * ─────────────────────────────────────────────────────────
         */
        $this->newLine();
        $this->line('<options=bold>Cuánto puede pesar lo que se sube</>');
        $this->newLine();

        $subida = (string) ini_get('upload_max_filesize');
        $envio = (string) ini_get('post_max_size');
        $tope = LimiteDeSubida::delServidor();

        $this->line('  upload_max_filesize: '.$subida.'   (cada archivo)');
        $this->line('  post_max_size:       '.$envio.'   (el formulario entero)');
        $this->newLine();

        if ($tope < 8192) {
            $this->warn('  ! El tope real son '.round($tope / 1024, 1).' MB, y se queda corto para un cartel en PNG.');
            $this->line('    Un cartel de curso en PNG pesa fácilmente 3 o 4 MB; el mismo en JPG,');
            $this->line('    menos de 1. Por eso el PNG falla y el JPG entra: no es el formato, es');
            $this->line('    el peso.');
            $this->newLine();
            $this->line('    El panel YA NO deja intentarlo: los campos de subida se ajustan solos a');
            $this->line('    este número y avisan antes de elegir el archivo. Para subirlo de verdad,');
            $this->line('    en el php.ini de esta máquina ('.(php_ini_loaded_file() ?: 'sin archivo').'):');
            $this->newLine();
            $this->line('        upload_max_filesize = 16M');
            $this->line('        post_max_size = 20M');
            $this->newLine();
            $this->line('    `post_max_size` SIEMPRE mayor que el otro: lleva dentro el archivo más');
            $this->line('    el resto del formulario. Después, reinicia Herd (o php-fpm).');
            $todoBien = false;
        } else {
            $this->info('  ✓ El tope real son '.round($tope / 1024, 1).' MB. De sobra para carteles y portadas.');
        }

        $this->newLine();

        if ($todoBien) {
            $this->info('Todo listo: imágenes y PDF se comprimen al subirlos.');
        } else {
            $this->line('Nada de lo anterior impide subir archivos. Solo cambia cuánto pesan.');
        }

        $this->newLine();

        // Se devuelve ÉXITO aunque falte algo: esto informa, no valida, y un
        // código de error haría fallar cualquier despliegue que lo encadene.
        return self::SUCCESS;
    }
}
