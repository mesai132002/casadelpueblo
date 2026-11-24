<?php

/*
|--------------------------------------------------------------------------
| Las carpetas de escritura se crean solas (2026-10-30)
|--------------------------------------------------------------------------
|
| POR QUÉ EXISTE. El .gitignore tapa storage/logs y storage/framework/views,
| cache y sessions enteras, así que un `git clone` nuevo llega SIN ellas. Sin
| storage/framework/views Laravel no puede compilar ni una plantilla («Please
| provide a valid cache path») y el sitio entero da 500. En el servidor solo
| se hace `git pull` e importar el .sql: nadie va a crearlas a mano.
|
| QUÉ HACE. Si falta alguna, la crea. No se suben a git a propósito: si el
| servidor ya tuviera un .gitignore suelto en una de ellas, un archivo nuevo
| en el repositorio con ese mismo nombre haría fallar el `git pull`.
|
| CUÁNTO CUESTA. Cuatro «¿existe esta carpeta?» por petición.
|
*/

return static function (string $base): void {
    foreach ([
        '/storage/framework/views',
        '/storage/framework/cache/data',
        '/storage/framework/sessions',
        '/storage/logs',
    ] as $carpeta) {
        if (! is_dir($base.$carpeta)) {
            @mkdir($base.$carpeta, 0775, true);
        }
    }
};
