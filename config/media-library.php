<?php

/*
|--------------------------------------------------------------------------
| medialibrary: SOLO lo que este proyecto cambia
|--------------------------------------------------------------------------
|
| El resto de opciones son las de fábrica del paquete
| (vendor/spatie/laravel-medialibrary/config/media-library.php): Laravel une
| este archivo con aquel y aquí gana lo que se escriba. No hace falta copiar
| el archivo entero.
|
*/

return [

    // Lo subido en el panel del servidor va a public/media/servidor/{id}/;
    // lo subido en desarrollo, a public/media/{id}/ como siempre.
    // Ver App\Respaldo\RutaDeMedios.
    'path_generator' => App\Respaldo\RutaDeMedios::class,

];
