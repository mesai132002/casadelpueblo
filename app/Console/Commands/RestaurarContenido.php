<?php

namespace App\Console\Commands;

use App\Microsites\MicrositeContentResolver;
use App\Models\Sitio;
use Database\Seeders\RespaldoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

/**
 * Mete en la base el contenido que traía el repositorio.
 *
 * ES EL COMPAÑERO DE `sitio:respaldar`, y el paso que faltaba para cerrar el
 * ciclo. Antes había una forma de sacar el contenido del proyecto y ninguna de
 * volverlo a meter que no fuera acordarse de una línea de `psql`.
 *
 *     ANTES DE SUBIR      php artisan sitio:respaldar   →  git add + push
 *     DESPUÉS DE TRAER    git pull  →  php artisan migrate
 *                                   →  php artisan sitio:restaurar
 *
 * PISA LO QUE HAYA EN ESTA MÁQUINA. El volcado empieza vaciando cada tabla, así
 * que restaurar SUSTITUYE el contenido local por el del repositorio; no mezcla.
 * Por eso este comando PREGUNTA antes, y por eso dice de cuándo es el archivo:
 * restaurar un respaldo de hace tres semanas sobre una tarde de trabajo sin
 * subir es la única forma de perder contenido con este sistema.
 *
 * Para guiones y para arrancar una máquina nueva —donde no hay nada que
 * perder— está el seeder directamente, que no pregunta nada:
 *
 *     php artisan db:seed --class=RespaldoSeeder --force
 */
class RestaurarContenido extends Command
{
    protected $signature = 'sitio:restaurar
        {--forzar : No preguntar. Para guiones y despliegues.}
        {--archivo= : Otro respaldo JSON, p. ej. database/respaldos/antes-de-traer-….json (el que deja sitio:traer-servidor)}';

    protected $description = 'Restaura en la base el contenido de database/respaldos/contenido.json';

    public function handle(): int
    {
        /*
         * SE BUSCA EL JSON Y, SI NO ESTÁ, EL SQL DE ANTES DE LA RONDA 19. Quien
         * traiga un repositorio viejo tiene que poder restaurar igual: el seeder
         * sabe leer los dos y avisa de lo que hace. Ver RespaldoSeeder.
         */
        $relativo = RespaldoSeeder::ARCHIVO;
        $archivo = database_path($relativo);
        $otro = (string) $this->option('archivo');

        if ($otro !== '') {
            // Un respaldo concreto (2026-10-22): sirve para deshacer un
            // `sitio:traer-servidor`, que guarda lo de antes en otro archivo.
            $archivo = is_file($otro) ? $otro : base_path($otro);
            $relativo = $otro;

            if (! File::exists($archivo)) {
                $this->error("No existe {$otro}.");

                return self::FAILURE;
            }
        } elseif (! File::exists($archivo)) {
            $relativo = RespaldoSeeder::ARCHIVO_VIEJO;
            $archivo = database_path($relativo);
        }

        if (! File::exists($archivo)) {
            $this->error('No hay ningún respaldo en database/'.RespaldoSeeder::ARCHIVO.'.');
            $this->line('Se genera con:  php artisan sitio:respaldar');

            return self::FAILURE;
        }

        $fecha = date('Y-m-d H:i', (int) filemtime($archivo));
        $peso = (int) round(filesize($archivo) / 1024);

        $this->line('Respaldo:  '.($otro !== '' ? $relativo : 'database/'.$relativo));
        $this->line('Del:       '.$fecha.'  ('.$peso.' KB)');
        $this->newLine();

        if (! $this->option('forzar')) {
            $this->warn('Esto SUSTITUYE el contenido de esta base por el del respaldo. Lo que');
            $this->warn('se haya editado aquí y no esté en el archivo se pierde.');
            $this->newLine();

            if (! $this->confirm('¿Restaurar?', false)) {
                $this->line('No se ha tocado nada.');

                return self::SUCCESS;
            }
        }

        // El trabajo de verdad lo hace el seeder, para que las dos vías —este
        // comando y `db:seed`— no puedan discrepar nunca.
        if ($otro !== '') {
            $this->info('Restauradas '.RespaldoSeeder::restaura($archivo).' filas desde '.$relativo.'.');
        } else {
            Artisan::call('db:seed', ['--class' => RespaldoSeeder::class, '--force' => true], $this->output);
        }

        /*
         * LIMPIAR LA CACHÉ NO ES OPCIONAL. El contenido publicado se sirve desde
         * caché y solo se reconstruye al publicar desde el panel; sin esto, el
         * sitio seguiría enseñando lo de antes de restaurar y la conclusión
         * natural sería que la restauración no funcionó.
         */
        $sitio = Sitio::actual();

        if ($sitio !== null) {
            MicrositeContentResolver::limpiarCache($sitio->getKey());
        }

        Sitio::olvidar();

        $this->newLine();
        $this->info('Listo. Caché de contenido limpiada.');
        $this->line('Si alguna imagen no se ve, el respaldo es de antes del 2026-11-30 y no trae');
        $this->line('la tabla archivos: súbela otra vez en el panel.');

        return self::SUCCESS;
    }
}
