<?php

use App\Http\Controllers\ModuleAssetController;
use App\Microsites\MicrositeContentResolver;
use App\Microsites\MicrositeRegistry;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/*
|--------------------------------------------------------------------------
| Ayudantes del contenido editable
|--------------------------------------------------------------------------
|
| Estas funciones son lo que hay detrás de las directivas @ms* de los blades
| (ver App\Providers\AppServiceProvider). El molde —clases, tamaños, posición—
| lo controla el código; el contenido que se vierte en él lo controla el panel.
| Lo que no pasa por aquí, simplemente no es editable, a propósito.
|
| Heredado de disfrutacms (app/helpers.php), podado: aquí no hay idiomas, ni
| noticias centrales, ni galerías, ni códigos QR.
|
*/

if (! function_exists('module_asset')) {
    /**
     * URL de un archivo público del módulo (hojas de estilo, scripts, imágenes).
     *
     * A las hojas de estilo y a los scripts se les añade una marca de versión
     * sacada de la fecha del archivo. Sin ella, como se sirven con un año de
     * caché, un cambio de diseño no llegaría NUNCA a quien ya hubiera visitado
     * el sitio: el navegador seguiría usando su copia vieja.
     *
     * A las imágenes no se les pone: cambian poco y sus direcciones se guardan
     * dentro del manifiesto de campos editables, donde una marca que cambia sola
     * solo añadiría ruido.
     */
    function module_asset(string $module, string $path): string
    {
        $module = trim($module, '/');
        $path = trim($path, '/');

        $encodedPath = implode('/', array_map('rawurlencode', explode('/', $path)));
        $url = url('/module-assets/'.rawurlencode($module).'/'.$encodedPath);

        if (! in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['css', 'js'], true)) {
            return $url;
        }

        // Memo por petición: una misma hoja de estilo se pide en varias vistas.
        static $versiones = [];
        $clave = $module.'/'.$path;

        if (! array_key_exists($clave, $versiones)) {
            $carpeta = ModuleAssetController::MODULOS[$module] ?? null;
            $archivo = $carpeta === null ? null : base_path($carpeta.'/'.$path);

            $versiones[$clave] = ($archivo !== null && is_file($archivo))
                ? (string) filemtime($archivo)
                : null;
        }

        return $versiones[$clave] === null ? $url : $url.'?v='.$versiones[$clave];
    }
}

if (! function_exists('microsite_declara')) {
    /**
     * ¿El sitio activo declara este campo en su manifiesto?
     *
     * Lo usa una plantilla compartida para decidir si marcar algo como editable
     * cuando no todas las páginas que la usan declaran ese campo.
     */
    function microsite_declara(string $key): bool
    {
        $resolver = app(MicrositeContentResolver::class);
        $activa = $resolver->claveActiva();

        if ($activa === null) {
            return false;
        }

        return array_key_exists($key, app(MicrositeRegistry::class)->fieldsByKey($activa));
    }
}

if (! function_exists('microsite_text_raw')) {
    /**
     * Valor editable en bruto (sin sanear). Base común de microsite_text() (HTML)
     * y microsite_plain() (escapado).
     */
    function microsite_text_raw(string $key, ?string $default = null): string
    {
        return app(MicrositeContentResolver::class)->field($key, $default);
    }
}

if (! function_exists('microsite_format')) {
    /**
     * Sanea el HTML de un campo editable dejando solo etiquetas de formato
     * seguras (negritas, cursiva, listas, enlaces…) y, si el contenido es un
     * único párrafo, lo desenvuelve para que encaje en contextos en línea.
     */
    function microsite_format(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        static $sanitizer = null;

        if ($sanitizer === null) {
            $config = (new HtmlSanitizerConfig)
                ->allowElement('p')
                ->allowElement('br')
                ->allowElement('strong')
                ->allowElement('b')
                ->allowElement('em')
                ->allowElement('i')
                ->allowElement('u')
                ->allowElement('s')
                ->allowElement('sub')
                ->allowElement('sup')
                ->allowElement('ul')
                ->allowElement('ol')
                ->allowElement('li')
                ->allowElement('h2')
                ->allowElement('h3')
                ->allowElement('blockquote')
                ->allowElement('a', ['href'])
                ->forceAttribute('a', 'rel', 'noopener nofollow')
                ->allowLinkSchemes(['https', 'http', 'mailto', 'tel']);

            $sanitizer = new HtmlSanitizer($config);
        }

        $clean = trim($sanitizer->sanitize($html));

        // Un solo párrafo → contenido en línea (evita romper diseños en línea).
        if (preg_match('#^<p>(.*)</p>$#s', $clean, $m) && ! str_contains($m[1], '<p')) {
            return $m[1];
        }

        return $clean;
    }
}

if (! function_exists('microsite_format_inline')) {
    /**
     * Como microsite_format() pero para contextos EN LÍNEA (títulos, botones,
     * cintillos): aplana cualquier bloque a contenido en línea, conservando el
     * texto y separando bloques con <br>. Así un formato de bloque pegado por
     * error nunca rompe el tamaño ni la posición del diseño.
     */
    function microsite_format_inline(string $html): string
    {
        $clean = microsite_format($html);

        if (! preg_match('#<(?:ul|ol|li|p|blockquote|h2|h3)\b#i', $clean)) {
            return $clean;
        }

        $clean = preg_replace('#</(?:p|li|blockquote|h2|h3)>#i', '<br>', $clean);
        $clean = preg_replace('#</?(?:ul|ol|li|p|blockquote|h2|h3)\b[^>]*>#i', '', $clean);
        $clean = preg_replace('#(?:\s*<br\s*/?>\s*)+#i', '<br>', $clean);

        return preg_replace('#^(?:<br>)+|(?:<br>)+$#i', '', trim($clean));
    }
}

if (! function_exists('microsite_text')) {
    /**
     * Texto editable EN LÍNEA (directiva @msText): titulares, botones, cintillos.
     * Se renderiza sin escapar, con formato en línea saneado.
     */
    function microsite_text(string $key, ?string $default = null): string
    {
        return microsite_format_inline(microsite_text_raw($key, $default));
    }
}

if (! function_exists('microsite_html')) {
    /**
     * Contenido editable de BLOQUE (directiva @msHtml): párrafos, listas, cita.
     */
    function microsite_html(string $key, ?string $default = null): string
    {
        return microsite_format(microsite_text_raw($key, $default));
    }
}

if (! function_exists('microsite_plain')) {
    /**
     * Texto editable para contextos donde el HTML NO es válido: atributos (alt,
     * aria-label) y bloques <script>. La directiva @msPlain lo escapa.
     */
    function microsite_plain(string $key, ?string $default = null): string
    {
        return microsite_text_raw($key, $default);
    }
}

if (! function_exists('microsite_lista')) {
    /**
     * UNA LISTA EDITABLE DE LONGITUD LIBRE. La estrena la ronda 13.
     *
     * ─────────────────────────────────────────────────────────────────────
     * QUÉ PROBLEMA RESUELVE, Y POR QUÉ NO BASTABA LO QUE HABÍA
     * ─────────────────────────────────────────────────────────────────────
     * Hasta ahora una lista del brochure se declaraba como N campos sueltos,
     * uno por posición (`…servicio.0`, `…servicio.1`). Eso deja CAMBIAR cada
     * rótulo y no deja AÑADIR ni QUITAR: cuántos hay lo fija el código, y
     * vaciar uno no lo borra —lo devuelve al texto de fábrica, que es la regla
     * de toda la casa—.
     *
     * Un campo de esta clase guarda la lista ENTERA en una sola fila, un
     * elemento por renglón, y en el panel sale como un repetidor con su
     * «Añadir» y su papelera. Añadir, quitar y reordenar pasan a ser del panel.
     *
     * ─────────────────────────────────────────────────────────────────────
     * VACÍO SIGUE SIGNIFICANDO «USA EL DE FÁBRICA»
     * ─────────────────────────────────────────────────────────────────────
     * Y eso es lo que permite estrenar esto sin cambiar ni una página
     * publicada: mientras nadie toque el repetidor, la lista que se pinta es la
     * que se le pasa aquí. Quien quiera dejarla EN BLANCO no puede —igual que
     * con cualquier otro campo del sitio—: para que una sección desaparezca
     * hay un interruptor propio, no un campo vacío.
     *
     * ─────────────────────────────────────────────────────────────────────
     * SE GUARDA COMO TEXTO, UN ELEMENTO POR RENGLÓN
     * ─────────────────────────────────────────────────────────────────────
     * No como JSON, y no es pereza: la columna `valor` de `contenidos_sitio`
     * es texto, el respaldo la vuelca como texto y la vista previa la lee como
     * texto. Un JSON ahí obligaría a decidir qué pasa cuando alguien lo rompe
     * a mano, y un renglón partido solo puede dar un elemento de más.
     *
     * Se tiran los renglones en blanco: el repetidor del panel deja uno al
     * añadir y no llenar, y un <li> vacío se ve como un fallo de maquetación.
     *
     * @param  array<int, string>  $default  La lista de fábrica.
     * @return array<int, string>
     */
    function microsite_lista(string $key, array $default = []): array
    {
        $limpia = static function (array $filas): array {
            $filas = array_map(static fn ($fila): string => trim((string) $fila), $filas);

            return array_values(array_filter($filas, static fn (string $fila): bool => $fila !== ''));
        };

        // Cadena vacía como valor por defecto en línea: así el resolutor
        // devuelve '' cuando no hay nada guardado, en vez de irse a buscar el
        // valor del manifiesto (que es esta misma lista, ya unida por
        // renglones, y volver a partirla sería dar dos vueltas).
        $guardado = microsite_text_raw($key, '');

        if (trim($guardado) === '') {
            return $limpia($default);
        }

        $filas = $limpia(preg_split('/\r\n|\r|\n/', $guardado) ?: []);

        // Una lista guardada con solo renglones en blanco es una lista que
        // nadie quiso vaciar: se cae al de fábrica, como cualquier otro campo.
        return $filas === [] ? $limpia($default) : $filas;
    }
}

if (! function_exists('microsite_whatsapp')) {
    /**
     * LA DIRECCIÓN DE WHATSAPP, ARMADA A PARTIR DEL NÚMERO Y DEL MENSAJE.
     *
     * POR QUÉ NO ES UN CAMPO DE ENLACE Y SON DOS CAMPOS. Lo era, y cambiarlo
     * exigía escribir a mano una dirección así:
     *
     *     https://wa.me/522791234567?text=Hola%2C%20quiero%20informaci%C3%B3n…
     *
     * Nadie edita eso sin equivocarse: hay que saber que el número va sin «+»
     * ni espacios, y hay que codificar el mensaje a mano —una coma es %2C y un
     * espacio es %20—. En la práctica, cambiar de número acababa siendo abrir
     * el volcado SQL y sustituir la cadena en sus dos apariciones, que es
     * exactamente lo que el panel existe para evitar.
     *
     * Ahora son dos campos que se leen como lo que son:
     *
     *     datos.contacto.whatsapp_numero   +52 279 123 4567
     *     datos.contacto.whatsapp_mensaje  Hola, quiero información…
     *
     * El número se limpia aquí (fuera los espacios, los guiones, los paréntesis
     * y el «+»), y el mensaje se codifica aquí. Quien edita escribe el número
     * como se lo dictan por teléfono.
     *
     * SIN NÚMERO NO DEVUELVE NADA, y la plantilla esconde el botón: un botón de
     * WhatsApp que abre una conversación con nadie es peor que no tenerlo.
     */
    function microsite_whatsapp(string $numeroPorDefecto = '', string $mensajePorDefecto = ''): string
    {
        /*
         * Los dos campos se declaran con `plano()` en el manifiesto, o sea que
         * viven en el cajón de textos ('es'), y por eso se leen los dos con
         * microsite_plain(). Es la regla del §9 de la guía de arquitectura: el
         * lector tiene que ser el del cajón donde se guarda, o el campo se
         * edita en el panel y no hace nada.
         */
        $numero = preg_replace('/\D+/', '', microsite_plain('datos.contacto.whatsapp_numero', $numeroPorDefecto));

        if ($numero === null || $numero === '') {
            return '';
        }

        $mensaje = trim(microsite_plain('datos.contacto.whatsapp_mensaje', $mensajePorDefecto));

        return 'https://wa.me/'.$numero
            .($mensaje === '' ? '' : '?text='.rawurlencode($mensaje));
    }
}

if (! function_exists('microsite_neutro')) {
    /**
     * Valor de un campo NEUTRO AL IDIOMA que no es ni un medio ni un enlace: un
     * número, una casilla de sí/no, una clave de opción.
     *
     * POR QUÉ HACE FALTA, y es la clase de detalle que cuesta una tarde: el
     * contenido se guarda en dos cajones, 'es' para los textos y '_' para lo que
     * no se traduciría nunca, y CADA LECTOR MIRA EN UNO SOLO. microsite_plain()
     * mira en 'es'; microsite_media() y microsite_url(), en '_'. Un campo de tipo
     * casilla o número se guarda en '_' —lo decide EditarContenido::localeDe()—
     * así que leerlo con microsite_plain() no encuentra nunca lo guardado y
     * devuelve siempre el valor de fábrica, sin ningún error a la vista: el campo
     * se ve en el panel, se guarda bien y no hace nada.
     *
     * Se apoya en el mismo lector que los enlaces, que ya miraba donde toca; lo
     * que aporta es el NOMBRE, para que nadie tenga que llamar microsite_url()
     * para leer un número y preguntarse por qué.
     *
     * Lo usa la barra del sitio para el orden y la visibilidad de cada
     * entrada del menú.
     */
    function microsite_neutro(string $key, ?string $default = null): string
    {
        return app(MicrositeContentResolver::class)->link($key, $default);
    }
}

if (! function_exists('microsite_alineaciones_css')) {
    /**
     * LA ALINEACIÓN DE CADA TEXTO, ELEGIDA EN EL PANEL (2026-10-30).
     *
     * «Que se pueda alinear CUALQUIER texto desde el panel: a la izquierda, a
     * la derecha, justificado o centrado.» Devuelve un bloque <style> con una
     * regla por texto cambiado, y nada si no se cambió ninguno.
     *
     * POR QUÉ CSS Y NO UNA CLASE EN CADA PLANTILLA. Todo texto editable ya va
     * dentro de un elemento marcado con `data-ms-field="<clave>"` (es lo que
     * usa la vista previa del panel), así que la regla lo encuentra sin tocar
     * ni una plantilla: un texto nuevo trae su alineación gratis.
     *
     * `!important` porque la elige quien edita y tiene que ganarle a la hoja
     * (un titular centrado por diseño se puede justificar). Va también a los
     * hijos directos: un párrafo con formato pinta sus <p> dentro del marcado.
     * `justify-content` mueve lo que va en fila (un verbo con su icono); en un
     * bloque normal no hace nada.
     *
     * La clave se comprueba antes de escribirla: va dentro de un selector.
     */
    function microsite_alineaciones_css(): string
    {
        $resolver = app(MicrositeContentResolver::class);

        if (! $resolver->estaActivo()) {
            return '';
        }

        $filas = [
            'left' => 'flex-start',
            'center' => 'center',
            'right' => 'flex-end',
            'justify' => null,
        ];

        $reglas = [];

        foreach ($resolver->alineaciones() as $clave => $alineacion) {
            if (preg_match('/^[A-Za-z0-9_.\-]+$/', $clave) !== 1 || ! array_key_exists($alineacion, $filas)) {
                continue;
            }

            $selector = '[data-ms-field="'.$clave.'"]';
            $fila = $filas[$alineacion] === null ? '' : 'justify-content:'.$filas[$alineacion].'!important;';

            $reglas[] = $selector.','.$selector.'>*{text-align:'.$alineacion.'!important}';

            if ($fila !== '') {
                $reglas[] = $selector.'{'.$fila.'}';
            }
        }

        return $reglas === [] ? '' : '<style>'.implode("\n", $reglas).'</style>';
    }
}

if (! function_exists('microsite_media')) {
    /**
     * URL de un campo multimedia (directiva @msMedia). Devuelve el archivo subido
     * desde el panel si existe; si no, el valor por defecto del blade y, en su
     * defecto, el del manifiesto.
     */
    function microsite_media(string $key, ?string $default = null): string
    {
        return app(MicrositeContentResolver::class)->media($key, $default);
    }
}

if (! function_exists('microsite_url')) {
    /**
     * URL de un ENLACE EXTERNO editable (directiva @msLink): redes sociales,
     * formularios externos. Los enlaces INTERNOS (route(), /ruta, #ancla) se
     * dejan sin marcar a propósito: nadie puede redirigir la navegación del
     * sitio desde el panel.
     */
    function microsite_url(string $key, ?string $default = null): string
    {
        return app(MicrositeContentResolver::class)->link($key, $default);
    }
}

if (! function_exists('microsite_publicacion_url')) {
    /**
     * URL de la PUBLICACIÓN elegida en el panel para este punto de enlace.
     * Cadena vacía si no hay ninguna, si ya no existe o si no está publicada.
     */
    function microsite_publicacion_url(string $key): string
    {
        return app(MicrositeContentResolver::class)->publicacionUrl($key);
    }
}

if (! function_exists('microsite_publicacion_href')) {
    /**
     * Atributo href de un enlace a una publicación (directiva @msPublicacion), o
     * NADA si no hay publicación elegida.
     *
     * Devuelve el atributo entero, y no solo la URL, justo para poder no
     * devolver nada: un href="" haría que el enlace recargara la propia página,
     * de modo que una tarjeta sin destino parecería un enlace roto en vez de no
     * ser un enlace. Un <a> sin href no es un enlace, y el CSS lo distingue con
     * :not([href]).
     */
    function microsite_publicacion_href(string $key): string
    {
        $url = microsite_publicacion_url($key);

        // Deja escrito en el HTML QUÉ acción lleva el elemento. Es un atributo
        // DISTINTO de data-ms-field a propósito: ese lo usa la vista previa para
        // seleccionar campos, y esta capa cubre la tarjeta entera.
        $marca = 'data-ms-link="'.e($key).'"';

        return $url === '' ? $marca : 'href="'.e($url).'" '.$marca;
    }
}

if (! function_exists('microsite_accion')) {
    /**
     * Atributos de un elemento CLICABLE configurable desde el panel (directiva
     * msAccion): href, target y rel, o ningún enlace si se dejó sin destino.
     * Va DENTRO de la etiqueta, con arroba delante en el blade:
     * <a class="btn p" msAccion('inicio.hero.cta')>
     *
     * Generaliza a msLink (solo afuera) y msPublicacion (solo adentro): aquí
     * quien edita elige entre las dos, y además si abre en pestaña nueva, sin
     * tocar el blade. Son cuatro valores guardados bajo claves hijas de la misma
     * clave:
     *
     *     <key>.tipo     '' | 'ninguno' | 'publicacion' | 'url'
     *     <key>.pagina   id de la publicación elegida
     *     <key>.url      dirección externa
     *     <key>.pestana  '1' para abrir en pestaña nueva
     *
     * @param  array<string, mixed>  $opciones
     */
    function microsite_accion(string $key, string|array|null $default = null, array $opciones = []): string
    {
        // La forma corta con solo opciones omite la dirección de fábrica.
        if (is_array($default)) {
            $opciones = $default;
            $default = null;
        }

        $url = microsite_accion_url($key, $default);
        $marca = 'data-ms-link="'.e($key).'"';

        if ($url === '') {
            return $marca;
        }

        $attrs = 'href="'.e($url).'" '.$marca;

        // rel="noopener noreferrer" acompaña siempre a target="_blank": sin él,
        // la página que se abre puede manipular la nuestra por window.opener.
        if (microsite_url("{$key}.pestana", empty($opciones['pestana']) ? '' : '1') === '1') {
            $attrs .= ' target="_blank" rel="noopener noreferrer"';
        }

        return $attrs;
    }
}

if (! function_exists('microsite_accion_url')) {
    /**
     * A dónde lleva una ACCIÓN: la URL ya resuelta, o cadena vacía si se dejó sin
     * destino. Se expone aparte porque a veces la plantilla necesita SABER si hay
     * destino antes de decidir qué etiqueta pinta (un <a> si lleva a alguna
     * parte; si no, el <button> que era, que sí recibe el foco con el teclado).
     */
    function microsite_accion_url(string $key, ?string $default = null): string
    {
        $tipo = microsite_url("{$key}.tipo", '');
        $publicacion = microsite_publicacion_url("{$key}.pagina");

        // Tipo vacío significa que NADIE lo ha configurado todavía (distinto de
        // 'ninguno', que es la decisión explícita de que no enlace). En ese caso
        // se deduce de lo que haya, en este orden.
        if ($tipo === '') {
            $tipo = match (true) {
                $publicacion !== '' => 'publicacion',
                ($default ?? '') !== '' => 'url',
                default => 'ninguno',
            };
        }

        return match ($tipo) {
            'publicacion' => $publicacion,
            'url' => microsite_url("{$key}.url", $default ?? ''),
            default => '',
        };
    }
}
