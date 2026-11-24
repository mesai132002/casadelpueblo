<?php

namespace App\Console\Commands;

use App\Microsites\BladeSchema;
use App\Microsites\MicrositeRegistry;
use Illuminate\Console\Command;

/**
 * Reconstruye el manifiesto de campos editables tras tocar los blades.
 *
 * CUÁNDO SE CORRE: cada vez que se añade, se quita o se renombra una directiva
 *
 * @ms* en un blade. El manifiesto se cachea en disco validado contra la fecha
 * del blade más reciente, así que casi siempre se invalida solo; este comando
 * es la forma de forzarlo y —más importante— de VERIFICAR que el campo nuevo de
 * verdad apareció, que es lo que evita el «lo marqué y no sale en el panel».
 *
 * El render público NO depende de esto: la directiva lleva su propio valor de
 * fábrica, así que aunque la caché esté fría la página se pinta igual.
 */
class EscanearMicrositios extends Command
{
    protected $signature = 'micrositios:escanear {--detalle : Lista los campos encontrados, uno por línea}';

    protected $description = 'Vuelve a escanear los blades y reconstruye el manifiesto de campos editables';

    public function handle(MicrositeRegistry $registro): int
    {
        BladeSchema::flush();

        $total = 0;

        foreach ($registro->keys() as $clave) {
            $campos = $registro->fields($clave);
            $total += count($campos);

            $this->info(sprintf('%s: %d campos editables.', $registro->label($clave) ?? $clave, count($campos)));

            if (! $this->option('detalle')) {
                continue;
            }

            foreach ($campos as $campo) {
                $this->line(sprintf(
                    '  %-52s %-12s %s',
                    $campo['key'] ?? '?',
                    $campo['type'] ?? '?',
                    $campo['group'] ?? '',
                ));
            }
        }

        if ($total === 0) {
            $this->warn('No se encontró ni un campo. Revisa que las directivas @ms* lleven su clave como cadena literal: el escáner no puede leer una clave armada con una variable.');

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('Manifiesto reconstruido. Compruébalo en /admin/contenido antes de dar el cambio por bueno.');

        return self::SUCCESS;
    }
}
