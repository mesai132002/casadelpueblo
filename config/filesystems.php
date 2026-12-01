<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        /*
         * LO QUE SE SUBE DESDE EL PANEL (portadas, carrusel, figuras y PDF de
         * las noticias, la imagen para compartir).
         *
         * DESDE EL 2026-11-30 VIVE EN LA BASE, no en una carpeta: driver `base`
         * (App\Archivos\DiscoEnLaBase, tabla `archivos`). La base de PostgreSQL
         * la comparten la laptop y el servidor de pruebas: una imagen subida
         * en uno se ve al momento en el otro, sin
         * git ni .zip. La sirve /media/{ruta} (App\Http\Controllers\MedioController).
         * El panel y medialibrary no notan la diferencia:
         * siguen usando el disco `public`.
         *
         * 'url' ES RELATIVA, sin http(s):// —una página https nunca pide sus
         * imágenes por http (el «contenido mixto» de octubre de 2026)—, PERO
         * LLEVA LA SUBCARPETA de APP_URL delante: en
         * http://SERVIDOR/carpeta/casadelpueblo las imágenes son
         * /carpeta/casadelpueblo/media/…, no /media/… (que sería otra
         * aplicación del servidor). En la raíz de un dominio queda /media.
         *
         * La tabla `media` y los campos de imagen guardan la ruta DENTRO del
         * disco (`9/portada.jpg`), no la dirección.
         */
        'public' => [
            'driver' => 'base',
            'url' => rtrim((string) parse_url((string) env('APP_URL', ''), PHP_URL_PATH), '/').'/media',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    // VACÍO A PROPÓSITO: el disco público ya vive dentro de public/media (ver
    // arriba), así que `php artisan storage:link` no tiene nada que enlazar.
    'links' => [],

];
