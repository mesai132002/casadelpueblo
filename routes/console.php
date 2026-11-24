<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Tareas programadas
|--------------------------------------------------------------------------
|
| Una sola, y no es opcional: borrar las solicitudes que pasaron del plazo de
| conservación. La tabla `solicitudes` es la única con datos personales de
| terceros y la LFPDPPP obliga a no guardarlos más de lo necesario.
|
| Para que corra sola hace falta la línea de cron del servidor (pendiente con
| quien lo administra; NO es un paso de cada despliegue):
|
|     * * * * * cd /ruta/al/proyecto && php artisan schedule:run >> /dev/null 2>&1
|
| Mientras no esté, se borran a mano en el panel → Solicitudes, o con:
|
|     php artisan sitio:depurar-solicitudes --simular
|
*/

Schedule::command('sitio:depurar-solicitudes')
    ->dailyAt('03:30')
    ->timezone(config('app.timezone'))
    ->withoutOverlapping();
