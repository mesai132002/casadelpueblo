<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * El sembrado de una base NUEVA en la laptop (php artisan migrate --seed).
 *
 * Solo la primera vez: después, el contenido viaja con sitio:respaldar /
 * sitio:restaurar (database/respaldos/contenido.json) y con el .sql del
 * servidor. El servidor NUNCA corre seeders.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SitioSeeder::class,
            TipoPublicacionSeeder::class,
            MuestraSeeder::class,
        ]);
    }
}
