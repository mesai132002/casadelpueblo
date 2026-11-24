<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Proxies de confianza
    |--------------------------------------------------------------------------
    |
    | QUÉ DECIDE ESTO, EN UNA FRASE: de dónde saca Laravel la IP del visitante.
    |
    | El tope del formulario —cinco envíos por minuto y por IP— y cualquier
    | registro que diga «quién» dependen de `$request->ip()`. Sin proxies de
    | confianza, esa IP es la de la conexión, que es lo correcto cuando nginx o
    | Apache sirven el sitio directamente.
    |
    | CUÁNDO HAY QUE CAMBIARLO. Si el sitio queda detrás de algo —Cloudflare, un
    | balanceador, el proxy de un cPanel—, la IP de la conexión pasa a ser la del
    | proxy y **todos los visitantes comparten IP**: los cinco envíos por minuto
    | serían para el sitio entero, y el sexto visitante recibiría un 429 sin
    | haber hecho nada. Para que Laravel lea la IP real de `X-Forwarded-For`, hay
    | que declarar aquí quién es el proxy.
    |
    | Y POR QUÉ NACE VACÍO, QUE ES LA PARTE QUE IMPORTA: confiar en esa cabecera
    | SIN un proxy delante es peor que no tenerla. `X-Forwarded-For` la escribe
    | quien llama, así que cualquiera podría inventarse una IP distinta en cada
    | envío y saltarse el tope por completo. Vacío = no se confía en nadie.
    |
    | CÓMO SE PONE EN EL SERVIDOR: la variable TRUSTED_PROXIES del .env, y nada
    | más. No hay que tocar código, ni migrar, ni sembrar nada.
    |
    |   TRUSTED_PROXIES=                       sin proxy delante (lo de hoy)
    |   TRUSTED_PROXIES=10.0.0.8,10.0.0.9      las IP del proxy, separadas por comas
    |   TRUSTED_PROXIES=*                      confía en quien llame: SOLO si el
    |                                          sitio no es alcanzable más que a
    |                                          través del proxy
    |
    | Cómo saber si hace falta: después de desplegar, que quien administra el servidor diga si hay
    | algo delante. Si no lo sabe, se ve en el registro del servidor web —si la
    | IP que aparece es siempre la misma, hay proxy— o mirando si llegan las
    | cabeceras `X-Forwarded-For`.
    |
    */

    'proxies' => env('TRUSTED_PROXIES'),

];
