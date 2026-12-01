<?php

use App\Support\Captcha;

/*
|--------------------------------------------------------------------------
| Content Security Policy
|--------------------------------------------------------------------------
|
| Lista blanca de los sitios a los que el navegador PUEDE pedirle cosas mientras
| muestra una página de La Casa del Pueblo. Todo lo que no esté aquí queda bloqueado por
| el propio navegador.
|
| Para qué sirve: si un día el sitio carga algo de un tercero y ese tercero es
| comprometido, su código se ejecuta con todos los permisos de la página. La CSP
| no evita que eso pase, pero encierra el daño: ese código no puede mandar nada a
| un servidor que no esté en esta lista.
|
| Esta política es CORTA a propósito, y es una ventaja real de cómo está hecho el
| sitio: sin Tailwind en el navegador, sin CDN y con las tipografías
| autoalojadas, casi todo es 'self'. Si mañana se añade una librería externa hay
| que apuntarla aquí o el navegador la bloqueará en silencio (se ve en la
| consola).
|
*/

/*
| ═════════════════════════════════════════════════════════════════════════════
| LOS ORÍGENES DEL CAPTCHA, TRAÍDOS DE SU PROPIA CONFIGURACIÓN
| ═════════════════════════════════════════════════════════════════════════════
| El widget del captcha lo sirve un tercero —Google o Cloudflare, según lo que
| diga CAPTCHA_PROVEEDOR— y sin estos orígenes en la lista el navegador lo
| BLOQUEA EN SILENCIO: la página se pinta entera, el reto no aparece, y lo único
| que queda es una línea en la consola que nadie está mirando. Es el fallo que
| documentacion/conectar-formularios.md ya avisa para `form-action`, y el que
| hace perder media tarde la primera vez.
|
| SE LEE DE config/captcha.php CON UN `require`, Y NO SE COPIA AQUÍ. Así los
| dominios de cada proveedor viven en un solo sitio, junto al resto de sus
| ajustes: añadir un proveedor nuevo es tocar ese archivo y ya.
|
| Y ES UN `require` A PELO, no `config('captcha...')`, a propósito: esto se
| evalúa MIENTRAS se cargan los archivos de configuración, cuando ni el
| contenedor ni el resto de la configuración existen todavía. Preguntar por
| `config()` aquí devolvería null unas veces y el valor otras, según el orden en
| que el framework recorra la carpeta — que es el peor fallo posible, porque
| depende del sistema de archivos. Un `require` siempre da lo mismo.
|
| QUIÉN GANA LO DECIDE `Captcha::resuelve()`, LA MISMA FUNCIÓN QUE USA EL SITIO,
| y por eso es `static` y recibe el array en vez de leer la configuración: aquí
| no hay contenedor que pueda darnos el objeto. Que los dos lados llamen a la
| misma función es lo único que garantiza que el widget que se pinta y los
| dominios que se abren sean SIEMPRE los del mismo proveedor. Escrito dos veces,
| el día que se cambie a Turnstile se cambiaría uno y no el otro, y el reto
| dejaría de verse sin que nada diera error.
|
| Si el captcha está apagado esto queda vacío y la política del sitio público se
| queda tan corta como era.
*/
$captcha = require __DIR__.'/captcha.php';
$proveedorDelCaptcha = Captcha::resuelve($captcha);

$origenesDelCaptcha = $proveedorDelCaptcha === ''
    ? []
    : array_values(array_filter((array) ($captcha['proveedores'][$proveedorDelCaptcha]['csp'] ?? [])));

return [

    'enabled' => env('CSP_ENABLED', true),

    /*
    | Modo de prueba. En true la cabecera sale como Report-Only: el navegador NO
    | bloquea nada, solo avisa en la consola de lo que habría bloqueado. Es la
    | forma de estrenar la política en una máquina nueva sin romper nada.
    */
    'report_only' => env('CSP_REPORT_ONLY', false),

    /*
    | Rutas exentas, por prefijo. Vacío a propósito: el panel también la lleva,
    | que es justo donde vive la sesión que vale la pena proteger.
    */
    'except' => [],

    'directives' => [

        // Todo lo que no tenga regla propia más abajo: solo este servidor.
        'default-src' => ["'self'"],

        /*
         * JavaScript. 'unsafe-inline' hace falta porque el puente de la vista
         * previa se inyecta dentro del HTML.
         *
         * SIN 'unsafe-eval', y es lo que distingue esta política de la del
         * proyecto de referencia: nada del sitio público compila cadenas como
         * JavaScript. Su código son tres archivos propios servidos desde aquí.
         * El panel sí lo necesita, y lo tiene abajo, solo él.
         *
         * LA EXCEPCIÓN ES EL CAPTCHA, y es la primera cosa de fuera que carga el
         * sitio público. Se le da lo justo: el origen de su script, acotado por
         * ruta, y nada más. Con el captcha apagado esta lista vuelve a ser la de
         * antes, de dos elementos.
         */
        'script-src' => [...["'self'", "'unsafe-inline'"], ...$origenesDelCaptcha],

        // Estilos: los del módulo y el bloque en línea que emite la paleta.
        'style-src' => ["'self'", "'unsafe-inline'", 'https://fonts.googleapis.com'],

        // Tipografías: las del diseño (Alegreya y Atkinson Hyperlegible) llegan
        // de Google Fonts. Pendiente: servirlas desde el propio sitio y quitar esto.
        'font-src' => ["'self'", 'data:', 'https://fonts.gstatic.com'],

        // Imágenes: las del módulo, las subidas y las incrustadas en base64.
        'img-src' => ["'self'", 'data:', 'blob:'],

        /*
         * Peticiones del navegador: solo a este servidor… Y AL CAPTCHA.
         *
         * Se añadió después de que el sitio estuviera en producción, y por eso
         * conviene contarlo: el script de reCAPTCHA hace un `fetch` DESDE LA
         * PÁGINA (a /recaptcha/api2/clr) en cuanto alguien toca la casilla. La
         * documentación de Google solo habla de `script-src` y `frame-src`, y con
         * esas dos el widget se pinta perfecto — el bloqueo solo aparece al
         * interactuar, en la consola, como «violates connect-src 'self'». Una
         * prueba que mira si el widget se pinta no lo ve nunca.
         *
         * Con el captcha apagado la lista vuelve a ser `'self'` a secas.
         */
        'connect-src' => [...["'self'"], ...$origenesDelCaptcha],

        // Nadie puede meter el sitio en un marco salvo el propio panel, que sí
        // lo hace: la vista previa vive en un iframe del mismo origen.
        'frame-ancestors' => ["'self'"],

        /*
         * QUÉ PUEDE METER EL SITIO EN UN MARCO. Es la dirección contraria a la
         * de arriba y se confunden con facilidad: `frame-ancestors` dice quién
         * puede enmarcarnos, `frame-src` qué podemos enmarcar nosotros.
         *
         * Hasta el captcha esta directiva NO EXISTÍA en la política del sitio
         * público, y no hacía falta: sin ella se cae a `default-src`, que es
         * `'self'`. Ahora sí hace falta, porque LOS DOS PROVEEDORES PINTAN EL
         * RETO DENTRO DE UN IFRAME SUYO — la casilla de Google es un iframe de
         * www.google.com, y sin este permiso sale un hueco en blanco.
         *
         * Con el captcha apagado la lista queda en `'self'` y todo sigue igual:
         * `'self'` está para que la directiva no se quede vacía, porque una
         * directiva vacía la omite el middleware y entonces volveríamos a
         * `default-src` — que da lo mismo, pero por un camino menos evidente.
         */
        'frame-src' => [...["'self'"], ...$origenesDelCaptcha],

        // Nada de <object> ni <embed>.
        'object-src' => ["'none'"],

        // Los formularios solo pueden enviarse a este servidor. Si algún día el
        // diagnóstico se manda a un servicio externo (§2.9, vía B), su dominio
        // tiene que entrar aquí o el navegador bloqueará el envío.
        'form-action' => ["'self'"],

        // La etiqueta <base> no puede cambiarse: es una vía clásica para
        // reescribir a dónde apuntan todos los enlaces relativos de la página.
        'base-uri' => ["'self'"],

    ],

    /*
    |--------------------------------------------------------------------------
    | Excepciones por ruta
    |--------------------------------------------------------------------------
    |
    | Una directiva declarada aquí REEMPLAZA a la de arriba cuando la petición
    | encaja con el patrón. No se acumulan: así se lee de un vistazo con qué
    | política corre cada zona, en vez de tener que juntar dos listas.
    |
    */
    'rutas' => [

        [
            /*
             * EL PANEL NECESITA 'unsafe-eval'. No es una concesión perezosa: lo
             * mueven Livewire y Alpine, que evalúan cadenas como JavaScript para
             * resolver sus expresiones (x-show="isProcessing" y compañía). Sin
             * ese permiso el panel se queda muerto: los botones no responden y
             * el formulario no guarda, y el navegador solo lo dice en su consola.
             *
             * Se le da AL PANEL Y SOLO AL PANEL. En disfrutacms la política es
             * una sola y ese permiso acaba aplicándose también a las páginas que
             * ve todo el mundo; aquí el sitio público se queda estricto, que es
             * donde de verdad importa.
             */
            'patron' => 'admin*',
            'directives' => [
                'script-src' => ["'self'", "'unsafe-inline'", "'unsafe-eval'"],
                // La vista previa del borrador se pinta en un iframe del propio
                // sitio dentro del editor.
                'frame-src' => ["'self'"],
            ],
        ],

    ],

];
