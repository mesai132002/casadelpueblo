<?php

namespace App\Console\Commands;

use App\Respaldo\ArchivosHuerfanos;
use Illuminate\Console\Command;

/**
 * `php artisan sitio:limpiar-medios` (2026-11-18): lista los archivos de
 * la tabla `archivos` (antes public/media) que ya no usa nadie y, con --borrar,
 * los borra.
 *
 * SOLO EN ESTA MÁQUINA, NUNCA EN EL SERVIDOR (regla 9). Lo borrado aquí se
 * borra allá con el `git pull`, porque public/media viaja en git.
 *
 * CÓRRELO DESPUÉS DE TRAER LO DEL SERVIDOR (`sitio:traer-servidor`), y no
 * antes: con la base de esta máquina atrasada, una imagen que alguien acaba
 * de poner en una ficha parecería sobrante. Con la base al día, lo que sale
 * aquí es basura de verdad:
 *
 *   · <id>/…         carpetas de Spatie sin su fila en `media`, o archivos que
 *                    no son el de su fila (restos de pruebas, por ejemplo);
 *   · publicaciones/  imágenes de bloques que ya no están en ningún cuerpo;
 *   · contenido/      imágenes de «Contenido del sitio» que se cambiaron.
 *
 * Nunca mira public/media/servidor/ (lo subido allá) ni livewire-tmp/. Cómo
 * decide, en App\Respaldo\ArchivosHuerfanos.
 *
 * Borrar al borrar una ficha ya lo hace la propia ficha (BorraSusArchivos);
 * esto es para lo que se quedó colgando por otros caminos.
 */
class LimpiarMedios extends Command
{
    protected $signature = 'sitio:limpiar-medios
        {--borrar : Borra lo que encuentre (pregunta antes)}
        {--force : Con --borrar, no pregunta}';

    protected $description = 'Lista (y con --borrar, borra) los archivos de la tabla archivos que ya no usa ninguna ficha ni el contenido del sitio';

    public function handle(): int
    {
        $sobran = ArchivosHuerfanos::busca();

        if ($sobran === []) {
            $this->info('La tabla archivos está limpia: todo lo que hay lo usa alguna ficha o el contenido del sitio.');

            return self::SUCCESS;
        }

        $disco = ArchivosHuerfanos::disco();
        $peso = array_sum(array_map(fn (string $ruta): int => (int) $disco->size($ruta), $sobran));

        $this->warn(count($sobran).' archivos que nadie usa ('.number_format($peso / 1048576, 1).' MB):');

        foreach ($sobran as $ruta) {
            $this->line('  '.$ruta);
        }

        if (! $this->option('borrar')) {
            $this->newLine();
            $this->line('Para borrarlos: php artisan sitio:limpiar-medios --borrar');
            $this->line('Hazlo DESPUÉS de sitio:traer-servidor, para que la base de aquí sea la del servidor.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm('¿Los borro? Se pueden recuperar de git mientras no hagas commit.', false)) {
            $this->line('No se borró nada.');

            return self::SUCCESS;
        }

        $borrados = ArchivosHuerfanos::borra($sobran);

        $this->info("Borrados {$borrados}. En git saldrán como borrados: súbelos con el commit y el servidor los quitará con el pull.");

        return self::SUCCESS;
    }
}
