<?php

namespace Database\Seeders;

use App\Models\Publicacion;
use App\Models\TipoPublicacion;
use Illuminate\Database\Seeder;

/**
 * Los tipos de fábrica de las noticias y actividades (Publicacion::TIPOS_DE_FABRICA).
 * Después se renombran, se añaden y se quitan en el panel. No pisa lo que ya
 * exista.
 */
class TipoPublicacionSeeder extends Seeder
{
    public function run(): void
    {
        $orden = 0;

        foreach (Publicacion::TIPOS_DE_FABRICA as $clave => $nombre) {
            $orden++;

            TipoPublicacion::firstOrCreate(
                ['clave' => $clave],
                ['nombre' => $nombre, 'orden' => $orden],
            );
        }

        TipoPublicacion::olvidar();

        $this->command?->info('Tipos de noticia y actividad listos: '.TipoPublicacion::query()->count().'.');
    }
}
