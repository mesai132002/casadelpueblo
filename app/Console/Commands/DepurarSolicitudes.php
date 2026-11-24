<?php

namespace App\Console\Commands;

use App\Models\Solicitud;
use Illuminate\Console\Command;

/**
 * Borra las solicitudes que pasaron del plazo de conservación (LFPDPPP).
 *
 * La tabla `solicitudes` es la única con datos personales de terceros. El plazo
 * es SOLICITUDES_MESES del .env (24 de fábrica). Lo programa routes/console.php
 * para las 03:30; mientras el servidor no tenga la línea de cron, se corre a
 * mano de vez en cuando (en la laptop no hace falta: allí no hay solicitudes
 * reales salvo las que traiga «Descargar datos» con la casilla marcada).
 */
class DepurarSolicitudes extends Command
{
    protected $signature = 'sitio:depurar-solicitudes {--simular : Dice cuántas borraría, sin borrar nada}';

    protected $description = 'Borra las solicitudes del formulario que pasaron del plazo de conservación (LFPDPPP)';

    public function handle(): int
    {
        $meses = (int) config('sitio.solicitudes.meses_de_conservacion');

        if ($meses <= 0) {
            $this->warn('La depuración está desactivada (SOLICITUDES_MESES=0): los datos personales se conservan sin límite.');
            $this->line('Si no es a propósito, pon un plazo en el .env.');

            return self::SUCCESS;
        }

        $corte = now()->subMonths($meses);

        $consulta = Solicitud::query()->where('created_at', '<', $corte);
        $cuantas = $consulta->count();

        if ($cuantas === 0) {
            $this->info(sprintf('Nada que borrar: ninguna solicitud es anterior al %s.', $corte->toDateString()));

            return self::SUCCESS;
        }

        if ($this->option('simular')) {
            $this->info(sprintf('Se borrarían %d solicitudes anteriores al %s.', $cuantas, $corte->toDateString()));

            return self::SUCCESS;
        }

        $consulta->delete();

        $this->info(sprintf('Borradas %d solicitudes anteriores al %s (plazo: %d meses).', $cuantas, $corte->toDateString(), $meses));

        return self::SUCCESS;
    }
}
