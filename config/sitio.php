<?php

/*
|--------------------------------------------------------------------------
| Ajustes del sitio La Casa del Pueblo
|--------------------------------------------------------------------------
|
| Todo lo que cambia de una máquina a otra se lee de aquí y NUNCA con env()
| desde una ruta o una vista: en cuanto se hace `php artisan config:cache`, el
| .env deja de cargarse y cualquier env() fuera de un archivo de configuración
| devuelve null. Ese es el fallo silencioso que este archivo evita.
|
*/

return [

    /*
    | ¿El sitio está cerrado al público con el aviso de obra?
    |
    | El valor por defecto es CERRADO, y es deliberado: quien no declare la
    | variable se queda con el aviso. Olvidarse de configurar una máquina nunca
    | expone un sitio a medias.
    |
    | Para abrirlo:  SITIO_EN_CONSTRUCCION=false
    |
    | La vista previa firmada del panel NO se ve afectada: sigue enseñando el
    | sitio entero, que es lo que permite cargar el contenido mientras el
    | público ve el aviso.
    */
    'en_construccion' => env('SITIO_EN_CONSTRUCCION', true),

    /*
    | Contraseña de las cuentas que crea SitioSeeder (solo en la laptop).
    |
    | Si no está en el .env, el seeder usa 'password' para no bloquear una
    | instalación de desarrollo, y lo dice por pantalla. Las cuentas llegan al
    | servidor con `sitio:servidor --usuarios`, por un canal privado.
    */
    'admin_password' => env('ADMIN_PASSWORD') ?: 'password',

    /*
    | Correo al que llega el aviso de cada solicitud del formulario.
    |
    | VACÍO = NO SE MANDA NADA, y las solicitudes se guardan igual en la base
    | (panel → Solicitudes). Está listo para cuando haya un buzón: se escribe
    | aquí la dirección y se llenan las líneas MAIL_* del .env. Mejor una del
    | propio dominio: algunos hostings rebotan los avisos a cuentas de fuera.
    */
    'correo_avisos' => env('SITIO_CORREO_AVISOS', ''),

    'solicitudes' => [

        /*
        | Cuántos meses se conservan las solicitudes antes de borrarse.
        |
        | NO ES UN DETALLE TÉCNICO. La tabla `solicitudes` es la única con datos
        | personales de terceros (nombre, teléfono, localidad) y en México aplica
        | la LFPDPPP, que obliga a no conservarlos más de lo necesario.
        |
        | Lo aplica `php artisan sitio:depurar-solicitudes`. Un cero desactiva la
        | depuración; hacerlo es una decisión, no un descuido.
        */
        'meses_de_conservacion' => (int) env('SOLICITUDES_MESES', 24),

        /*
        | Versión vigente del aviso de privacidad. Se guarda con cada solicitud:
        | un aviso que cambia deja obsoletos los consentimientos dados sobre el
        | anterior, y sin esta marca no habría forma de saber cuáles.
        */
        'aviso_version' => env('AVISO_PRIVACIDAD_VERSION', '2026-11'),

    ],

    /*
    | Noticias y actividades por página en el listado público (/noticias).
    */
    'publicaciones_por_pagina' => 9,

    /*
    | Cuántas noticias y actividades salen en la sección de la portada: la
    | primera, destacada con su imagen; las demás, en la lista de al lado.
    */
    'noticias_en_portada' => 4,

];
