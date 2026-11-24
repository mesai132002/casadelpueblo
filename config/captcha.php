<?php

/*
|--------------------------------------------------------------------------
| Captcha del formulario — la TERCERA capa de la única puerta abierta
|--------------------------------------------------------------------------
|
| El formulario de diagnóstico ya tenía dos defensas antes de esto, y siguen
| puestas porque no sobran:
|
|   1. La TRAMPA (`sitio_web`, regla `prohibited`): un robot la rellena, una
|      persona no la ve ni la puede enfocar.
|   2. EL TOPE POR IP (cinco envíos por minuto, `throttle:formulario`), que
|      `SeguridadFormularioTest` protege incluso contra un `X-Forwarded-For`
|      inventado.
|
| El captcha es la tercera, y la que cubre lo que las otras dos no: un robot
| que respeta la trampa y va despacio. NO SUSTITUYE A NINGUNA DE LAS DOS.
|
| ═════════════════════════════════════════════════════════════════════════
| DOS PROVEEDORES, Y EL CAMBIO NO NECESITA QUE NADIE LO ANUNCIE
| ═════════════════════════════════════════════════════════════════════════
| Se soportan los dos a propósito, porque el plan es estrenar con el de Google
| —cuyas llaves ya existen— y pasar a Turnstile de Cloudflare cuando el proyecto
| esté más asentado.
|
| DE FÁBRICA EL PROVEEDOR SE ELIGE SOLO (`CAPTCHA_PROVEEDOR=auto`): se recorre
| `orden` de arriba abajo y GANA EL PRIMERO QUE TENGA SUS DOS LLAVES. Con lo que
| hay hoy en el .env, eso es reCAPTCHA. El día del cambio basta con:
|
|     1. pegar las dos llaves de Turnstile, y
|     2. dejar las de Google vacías, borradas o comentadas.
|
| Y el sitio se pasa a Cloudflare en el siguiente `config:cache`, sin tocar una
| línea de código y sin que nadie tenga que acordarse de cambiar un interruptor
| aparte. Ese acordarse es justo lo que falla: las llaves se cambian con prisa,
| el interruptor se queda como estaba, y el captcha se apaga sin que se note.
|
| El orden importa y es el de `orden`: mientras Google tenga llaves, sigue
| ganando él. Así pegar unas llaves de Turnstile «para tenerlas» no cambia el
| captcha del sitio por sorpresa — el cambio ocurre cuando se retiran las otras,
| que es un gesto deliberado.
|
| SE PUEDE SEGUIR MANDANDO A MANO, y es lo que hacen las pruebas:
|
|     CAPTCHA_PROVEEDOR=recaptcha     fuerza ese, pase lo que pase
|     CAPTCHA_PROVEEDOR=turnstile     ídem
|     CAPTCHA_PROVEEDOR=              VACÍO = APAGADO del todo, el freno de mano
|
| Ojo con el último: vacío NO es «elige tú», es «ninguno». Es el interruptor para
| apagar el captcha deprisa si un día el proveedor da guerra, y es lo que usa
| phpunit.xml para toda la suite.
|
| No hay que tocar la vista, ni el controlador, ni la validación: los tres
| preguntan por `App\Support\Captcha` y ese objeto ya sabe qué cambia entre uno
| y otro (el script, la clase del div, el nombre del campo que llega en el POST
| y la dirección donde se comprueba el vale). `config/csp.php` también se ajusta
| solo: resuelve el proveedor con la MISMA función y coge sus dominios.
|
| ═════════════════════════════════════════════════════════════════════════
| APAGADO MIENTRAS NO HAYA LLAVES, Y ESO ES DELIBERADO
| ═════════════════════════════════════════════════════════════════════════
| `App\Support\Captcha::activo()` pide proveedor Y LAS DOS LLAVES. Sin ellas el
| widget no se pinta y la validación no exige nada: el formulario se queda como
| estaba, funcionando.
|
| Es al contrario que el interruptor de obra, que por defecto está CERRADO. Aquí
| el defecto seguro es APAGADO, porque un captcha a medias —widget sin llave
| pública, o llave pública sin secreto— no protege de nada y en cambio deja el
| formulario inservible: la persona no puede resolver un reto que no se pinta, y
| lo que se pierde es el trabajo que entra por esa puerta. Entre un formulario
| sin captcha y un formulario que nadie puede enviar, la respuesta no es dudosa.
|
| Efecto práctico: se puede subir este código al servidor ANTES de que las
| llaves estén en su .env, y el sitio no se entera. Cuando se peguen, se activa.
|
*/

return [

    /*
    | 'auto' (lo normal), 'recaptcha', 'turnstile', o VACÍO para apagarlo.
    |
    | Un nombre que no esté en `proveedores` se trata como apagado, no como
    | error: un .env mal escrito no puede tumbar el formulario.
    */
    'proveedor' => env('CAPTCHA_PROVEEDOR', 'auto'),

    /*
    | EL ORDEN DEL MODO 'auto': gana el primero que tenga sus dos llaves.
    |
    | Google va delante porque es el que está en marcha hoy. El día que se
    | retiren sus llaves, Turnstile queda el primero de la lista con llaves y
    | entra solo. Cambiar la preferencia el día de mañana es mover esta línea.
    */
    'orden' => ['recaptcha', 'turnstile'],

    /*
    | Segundos que se espera al proveedor antes de darlo por perdido.
    |
    | La comprobación es SÍNCRONA y ocurre mientras la persona espera con el
    | botón en «Enviando…», igual que el correo del aviso. Un proveedor colgado
    | retiene un proceso de PHP, así que el tope es corto a propósito.
    |
    | Qué pasa al agotarse: ver `Captcha::verifica()`. No se rechaza el envío.
    */
    'timeout' => (int) env('CAPTCHA_TIMEOUT', 5),

    /*
    | Qué hacer cuando el proveedor NO CONTESTA (cae, o se agota el tope de
    | arriba). Ojo: esto no es «el vale es inválido» —eso siempre se rechaza—,
    | es «no se pudo saber».
    |
    |   false (por defecto)  se deja pasar y se registra en el log.
    |   true                 se rechaza el envío.
    |
    | EL DEFECTO ES DEJAR PASAR, y es la misma decisión que ya está tomada en
    | `ContactoController::avisa()` para el correo: una caída de un tercero no
    | puede cerrar la puerta por la que entra el trabajo de la firma. Google
    | caído significaría CERO solicitudes hasta que alguien lo note, y nadie lo
    | nota, porque desde fuera se ve un formulario que simplemente no funciona.
    |
    | Se pone en true el día que el spam pese más que una solicitud perdida. Es
    | una decisión de negocio, no técnica, y por eso se escribe en el .env.
    */
    'rechazar_si_falla' => (bool) env('CAPTCHA_RECHAZAR_SI_FALLA', false),

    'proveedores' => [

        /*
        | ═════════════════════════════════════════════════════════════════
        | GOOGLE reCAPTCHA — TIENE QUE SER v2, LA CASILLA «No soy un robot»
        | ═════════════════════════════════════════════════════════════════
        | Al crear la llave en https://www.google.com/recaptcha/admin hay que
        | elegir «reCAPTCHA v2» y dentro de él la casilla «No soy un robot».
        |
        | SI LA LLAVE ES v3, ESTO NO FUNCIONA COMO SE ESPERA, y conviene saber
        | exactamente por qué, porque el fallo es de los que no dan error:
        |
        |   · En el navegador, una llave v3 puesta en un widget v2 no pinta nada
        |     y solo se queja en la consola («Invalid site key»). La persona ve
        |     un hueco donde debería estar el reto.
        |   · En el servidor es PEOR, porque sí parece funcionar: v3 no aprueba
        |     ni rechaza, devuelve `success: true` casi siempre y un `score` de
        |     0 a 1 que es donde está la información. Un código que solo mirara
        |     `success` daría por bueno a todos los robots.
        |
        | Por eso `Captcha::verifica()` MIRA EL `score` CUANDO VIENE: si el
        | proveedor lo manda, se exige que llegue al umbral de aquí abajo. Así
        | una llave v3 mal elegida queda protegida en el servidor aunque el
        | widget no se pinte. No es una invitación a usar v3: es el suelo para
        | que la equivocación no se convierta en un agujero.
        */
        'recaptcha' => [
            'site_key' => env('RECAPTCHA_SITE_KEY'),
            'secret_key' => env('RECAPTCHA_SECRET_KEY'),

            // El script del widget y la dirección donde el servidor canjea el
            // vale. La segunda NO la ve el navegador: la llama PHP.
            'script' => 'https://www.google.com/recaptcha/api.js',
            'verificacion' => 'https://www.google.com/recaptcha/api/siteverify',

            // Cómo se llama el campo que el widget añade al formulario, y la
            // clase del div que el script busca para pintarse. Las dos las fija
            // el proveedor: no se pueden elegir.
            'campo' => 'g-recaptcha-response',
            'clase' => 'g-recaptcha',

            /*
            | Los orígenes que la CSP tiene que permitir para que el widget se
            | pinte. LOS LEE config/csp.php DIRECTAMENTE de aquí, y por eso viven
            | junto al resto de los ajustes del proveedor y no allí: añadir un
            | proveedor tiene que ser tocar UN archivo, no acordarse de dos.
            |
            | Ese olvido es exactamente el que conectar-formularios.md ya avisa
            | para `form-action`, y el navegador lo castiga de la peor manera
            | posible: bloquea EN SILENCIO y solo lo dice en su consola.
            |
            | Google sirve el script desde dos dominios, mete el reto en un
            | iframe de www.google.com, Y ADEMÁS HACE UN `fetch` DESDE LA PÁGINA
            | (a /recaptcha/api2/clr) cuando alguien toca la casilla. Por eso
            | config/csp.php abre esta lista en TRES directivas —script-src,
            | frame-src y connect-src—. La tercera no sale en la documentación
            | de Google y se descubrió en producción: el widget se pintaba bien y
            | la consola se llenaba de «violates connect-src 'self'».
            |
            | Se acotan por ruta porque la CSP lo admite: no hace falta abrirle
            | google.com entero al sitio.
            */
            'csp' => [
                'https://www.google.com/recaptcha/',
                'https://www.gstatic.com/recaptcha/',
            ],

            /*
            | Umbral del `score`, y SOLO se aplica si el proveedor lo manda
            | (v3). Con la llave v2 que este proyecto espera, la respuesta no
            | trae `score` y este número no se usa nunca.
            |
            | 0.5 es el valor que recomienda Google. Más alto rechaza más
            | robots y también más personas reales.
            */
            'umbral' => (float) env('RECAPTCHA_UMBRAL', 0.5),
        ],

        /*
        | ═════════════════════════════════════════════════════════════════
        | CLOUDFLARE TURNSTILE — el destino, no el presente
        | ═════════════════════════════════════════════════════════════════
        | Las llaves se sacan en el panel de Cloudflare, apartado Turnstile. NO
        | hace falta que el dominio tenga el DNS en Cloudflare: basta una cuenta
        | gratuita y dar de alta el dominio del sitio.
        |
        | Por qué es a donde se va: es gratis sin tope de verificaciones (el de
        | Google es gratis hasta unas 10 000 al mes y luego se factura), casi
        | nunca pide un clic, y no manda los datos de quien rellena el
        | formulario a una empresa que además vende publicidad.
        |
        | ESO ÚLTIMO NO ES UN DETALLE EN ESTE PROYECTO. La tabla `contactos` es
        | la única con datos personales de terceros, aplica la LFPDPPP y cada
        | consentimiento queda sellado con la versión del aviso
        | (`AVISO_PRIVACIDAD_VERSION`). Meter a Google es meter un tercero que
        | trata datos personales —IP y comportamiento— para un servicio que
        | también alimenta su negocio publicitario: el aviso de privacidad tiene
        | que decirlo, y al cambiar el aviso hay que subirle la versión. Ver el
        | apartado del captcha en documentacion/conectar-formularios.md.
        |
        | Turnstile no exime de nombrarlo, pero es una nota a pie y no un
        | tratamiento nuevo del que haya que dar cuenta.
        */
        'turnstile' => [
            'site_key' => env('TURNSTILE_SITE_KEY'),
            'secret_key' => env('TURNSTILE_SECRET_KEY'),

            'script' => 'https://challenges.cloudflare.com/turnstile/v0/api.js',
            'verificacion' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',

            'campo' => 'cf-turnstile-response',
            'clase' => 'cf-turnstile',

            // Turnstile lo sirve todo —script y iframe— desde un solo dominio.
            'csp' => [
                'https://challenges.cloudflare.com',
            ],

            // Turnstile no puntúa: aprueba o no. El umbral no se usa, y queda
            // declarado para que las dos entradas tengan la misma forma y
            // `Captcha` no tenga que preguntar de quién es la configuración.
            'umbral' => null,
        ],

    ],

];
