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
         * LO QUE SE SUBE DESDE EL PANEL (portadas, retratos, PDF, miniaturas).
         *
         * DOS CAMBIOS DE OCTUBRE DE 2026, y los dos son los que hacen que un
         * `git pull` baste para que las imágenes se vean en el servidor:
         *
         * 1. 'root' ES UNA CARPETA DE VERDAD DENTRO DE public/, no
         *    storage/app/public detrás del enlace `php artisan storage:link`.
         *    Un enlace simbólico no viaja en git y el servidor no puede correr
         *    artisan, así que cada servidor nuevo se quedaba sin imágenes hasta
         *    que alguien creara el enlace a mano. Ahora Apache sirve los
         *    archivos directamente, como cualquier otro de public/.
         *
         *    Se llama `media` y no `storage` A PROPÓSITO: en el servidor ya
         *    existe public/storage como enlace (lo creó el primer despliegue).
         *    Si la carpeta de verdad usara ese mismo nombre, el pull chocaría
         *    con el enlace. Con otro nombre no hay nada con qué chocar.
         *
         * 2. 'url' ES RELATIVA ('/media'), no APP_URL + '/storage'. Con APP_URL,
         *    una página servida por https://<dominio> escribía sus
         *    imágenes como http://… cuando el .env del servidor decía http:
         *    el navegador las bloquea por «contenido mixto». Chrome a veces las
         *    sube a https por su cuenta y las enseña; Firefox, Safari y Edge,
         *    no. Se comprobó en producción el 2026-10-21: 16 de 17 imágenes
         *    pedidas por http://. Una dirección relativa hereda el esquema y el
         *    dominio de la página, sean los que sean.
         *
         * La tabla `media` y los campos de imagen guardan la ruta DENTRO del
         * disco (`9/portada.jpg`), no la dirección, así que el cambio no
         * obliga a tocar ni una fila de la base.
         */
        'public' => [
            'driver' => 'local',
            'root' => public_path('media'),
            'url' => '/media',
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
