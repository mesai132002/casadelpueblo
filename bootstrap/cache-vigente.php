<?php

/*
|--------------------------------------------------------------------------
| Las cachés viejas se tiran solas (octubre de 2026)
|--------------------------------------------------------------------------
|
| POR QUÉ EXISTE. En el servidor solo se hace `git pull` e
| importar el .sql: nadie corre `php artisan optimize:clear`. Pero si alguna vez
| se corrió `config:cache` o `route:cache` allí, Laravel sigue leyendo ESA foto
| vieja aunque el pull traiga configuración nueva —y deja de leer el .env—. El
| sitio se pinta entero y correcto con la configuración de antes, sin un error.
| Es la forma de fallo de siempre de este proyecto (ver el reporte del proyecto).
|
| QUÉ HACE. Antes de arrancar Laravel compara cada caché de bootstrap/cache con
| los archivos de los que salió. Si alguno es más nuevo —y `git pull` escribe
| los archivos que cambian con la hora del pull—, la caché se borra y Laravel
| vuelve a leer las fuentes. Las que se rehacen solas (paquetes y proveedores)
| se rehacen en esa misma petición; config y rutas se quedan sin caché, que en
| un sitio de este tamaño no se nota.
|
| CUÁNTO CUESTA. Si no hay ninguna caché —lo normal, porque aquí ya no se usan—
| son cinco comprobaciones de «¿existe este archivo?» por petición.
|
*/

return static function (string $base): void {
    $carpeta = $base.'/bootstrap/cache';

    if (! is_dir($carpeta)) {
        return;
    }

    $masReciente = static function (array $patrones): int {
        $maximo = 0;

        foreach ($patrones as $patron) {
            foreach (glob($patron) ?: [] as $archivo) {
                $maximo = max($maximo, (int) @filemtime($archivo));
            }
        }

        return $maximo;
    };

    $vendor = $base.'/vendor/composer/installed.json';

    // caché => los archivos de los que sale
    $reglas = [
        'config.php' => [$base.'/config/*.php', $base.'/.env'],
        'routes-v*.php' => [$base.'/routes/*.php', $base.'/modules/*/routes/*.php', $base.'/bootstrap/app.php'],
        'events.php' => [$base.'/app/Listeners/*.php', $base.'/app/Providers/*.php'],
        'packages.php' => [$vendor, $base.'/composer.json'],
        'services.php' => [$vendor, $base.'/bootstrap/providers.php', $base.'/config/app.php'],
    ];

    foreach ($reglas as $patronCache => $fuentes) {
        foreach (glob($carpeta.'/'.$patronCache) ?: [] as $cache) {
            if ($masReciente($fuentes) > (int) @filemtime($cache)) {
                @unlink($cache);
            }
        }
    }
};
