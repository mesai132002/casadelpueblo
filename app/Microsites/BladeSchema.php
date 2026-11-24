<?php

namespace App\Microsites;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Throwable;

/**
 * Genera un manifiesto de campos editables ESCANEANDO los blades de un
 * micrositio en busca de marcadores msText / msMedia.
 *
 * Cada marcador en el blade declara, en un solo lugar, que un elemento es
 * editable y cuál es su valor por defecto:
 *
 *     msText('carnaval.hero.inicio_label', 'Inicio')
 *     msMedia('carnaval.video', 'images/Centro_Historico/.../Carnaval.mp4')
 *
 * (con su arroba delante en el blade; aquí se omite porque en un comentario de
 * PHP una arroba a principio de línea se lee como anotación y el formateador
 * reordena el texto)
 *
 * El primer argumento es la KEY estable (identidad del campo en el CMS); el
 * segundo es el valor por defecto. Opcionalmente un tercer argumento (array de
 * literales) afina type/label/group/page, p. ej. ['type' => 'textarea'].
 *
 * La fuente de verdad es el propio blade: marcar un elemento equivale a
 * hacerlo editable y a que aparezca en el CMS, sin diccionario aparte. Así, el
 * texto escrito a mano (hoy invisible al CMS) se vuelve editable con solo
 * envolverlo.
 *
 * El escaneo es de tokens estáticos en el código (no parsea HTML renderizado),
 * por lo que es robusto. Sus límites: la key y el default deben ser literales de
 * cadena (no variables) para poder leerse; las keys generadas dinámicamente en
 * bucles no se descubren por esta vía.
 *
 * Rendimiento: el resultado se cachea en disco por ruta, validado contra el
 * mtime más reciente de los blades, y se memoiza por proceso. El render público
 * NO depende de este manifiesto (la directiva ya lleva su default inline); el
 * manifiesto solo se necesita para construir el formulario del CMS.
 */
class BladeSchema
{
    /** @var array<string, array<int, array<string, mixed>>> Memo por ruta (por proceso). */
    private static array $memo = [];

    /**
     * Campos editables descubiertos bajo un directorio de vistas.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function fromViews(string $path): array
    {
        $real = realpath($path);

        if ($real === false) {
            return [];
        }

        if (isset(self::$memo[$real])) {
            return self::$memo[$real];
        }

        [$files, $stamp] = self::bladeFiles($real);

        $cached = self::readCache($real, $stamp);

        if ($cached !== null) {
            return self::$memo[$real] = $cached;
        }

        $fields = self::parseFiles($files);

        self::writeCache($real, $stamp, $fields);

        return self::$memo[$real] = $fields;
    }

    /**
     * Borra la caché en disco y el memo (la usa `php artisan microsites:scan`).
     */
    public static function flush(): void
    {
        self::$memo = [];

        $dir = self::cacheDir();

        if (! is_dir($dir)) {
            return;
        }

        foreach (glob($dir.'/*.json') ?: [] as $file) {
            @unlink($file);
        }
    }

    /**
     * Lista de blades bajo $path y el mtime más reciente (sello de validez).
     *
     * @return array{0: array<int, string>, 1: int}
     */
    private static function bladeFiles(string $path): array
    {
        $files = [];
        $stamp = 0;

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
        );

        foreach ($iterator as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $files[] = $file->getPathname();
            $stamp = max($stamp, (int) $file->getMTime());
        }

        return [$files, $stamp];
    }

    /**
     * @param  array<int, string>  $files
     * @return array<int, array<string, mixed>>
     */
    private static function parseFiles(array $files): array
    {
        $fields = [];

        foreach ($files as $file) {
            $content = @file_get_contents($file);

            if ($content === false) {
                continue;
            }

            // @msText y @msHtml → campo con formato (editor rico).
            foreach (self::extractCalls($content, 'msText') as $expr) {
                if ($field = self::textField($expr)) {
                    $fields[] = $field;
                }
            }

            foreach (self::extractCalls($content, 'msHtml') as $expr) {
                if ($field = self::textField($expr)) {
                    $fields[] = $field;
                }
            }

            // @msPlain → campo plano (atributos, <script>): sin editor de formato.
            foreach (self::extractCalls($content, 'msPlain') as $expr) {
                if ($field = self::textField($expr, plain: true)) {
                    $fields[] = $field;
                }
            }

            foreach (self::extractCalls($content, 'msMedia') as $expr) {
                if ($field = self::mediaField($expr)) {
                    $fields[] = $field;
                }
            }

            // @msLink → enlace externo editable (campo url, neutro al idioma).
            foreach (self::extractCalls($content, 'msLink') as $expr) {
                if ($field = self::linkField($expr)) {
                    $fields[] = $field;
                }
            }

            // @msPublicacion → enlace a una publicación (subpágina) del propio
            // micrositio: en el editor se elige de una lista, no se escribe.
            foreach (self::extractCalls($content, 'msPublicacion') as $expr) {
                if ($field = self::publicacionField($expr)) {
                    $fields[] = $field;
                }
            }

            // @msAccion → un elemento clicable cuyo destino se configura en el
            // CMS. A diferencia del resto, UNA directiva produce VARIOS campos
            // (tipo de destino, publicación, dirección y pestaña nueva).
            foreach (self::extractCalls($content, 'msAccion') as $expr) {
                foreach (self::accionFields($expr) as $field) {
                    $fields[] = $field;
                }
            }
        }

        return $fields;
    }

    /**
     * Campo de texto a partir de la expresión de argumentos de un marcador
     * msText, msHtml o msPlain.
     *
     * msText y msHtml se renderizan como HTML saneado → campo con editor de
     * formato. msPlain se renderiza escapado (atributos, <script>) → campo plano.
     * El tipo derivado del contenido (text/textarea/richtext) solo da la pista de
     * tamaño del editor; el que sea "rico" o "plano" lo decide $plain.
     *
     * @return array<string, mixed>|null
     */
    private static function textField(string $expr, bool $plain = false): ?array
    {
        [$key, $default, $opts] = self::parseArgs($expr);

        if ($key === null) {
            return null; // key no literal (variable/expresión): no escaneable
        }

        // Clave con '::': reservada a espacios de nombres de traducción, que este
        // proyecto no usa (un solo idioma). Se ignora.
        if (str_contains($key, '::')) {
            return null;
        }

        $default ??= '';
        $path = explode('.', $key);

        if ($plain) {
            // Contexto sin HTML (atributo/script): campo plano, sin formato.
            $type = $opts['type'] ?? 'plain';
        } else {
            // Editor con formato. text (compacto) / textarea / richtext a lo ancho.
            $type = $opts['type'] ?? FieldNaming::textType($default);
        }

        return [
            'key' => $key,
            'page' => $opts['page'] ?? ($path[0] ?? 'general'),
            'group' => $opts['group'] ?? FieldNaming::group($path),
            'label' => $opts['label'] ?? FieldNaming::label($path),
            'type' => $type,
            'default' => $default,
        ];
    }

    /**
     * Campo multimedia a partir de la expresión de argumentos de un @msMedia(...).
     *
     * @return array<string, mixed>|null
     */
    private static function mediaField(string $expr): ?array
    {
        [$key, $default, $opts] = self::parseArgs($expr);

        if ($key === null) {
            return null;
        }

        $path = explode('.', $key);
        // El tipo se deduce de la extensión del archivo por defecto. Un campo de
        // audio suele nacer SIN default (p. ej. la audioguía, que si nadie sube
        // nada la lee el navegador), así que ese caso se declara a mano con
        // ['type' => 'audio'] y esta deducción no interviene.
        $type = $opts['type'] ?? match (true) {
            $default !== null && preg_match('/\.(mp4|webm|ogg|mov)$/i', $default) === 1 => 'video',
            $default !== null && preg_match('/\.(mp3|wav|m4a|aac|flac)$/i', $default) === 1 => 'audio',
            default => 'image',
        };

        return [
            'key' => $key,
            'page' => $opts['page'] ?? ($path[0] ?? 'general'),
            'group' => $opts['group'] ?? FieldNaming::group($path),
            'label' => $opts['label'] ?? FieldNaming::label($path),
            'type' => $type,
            // Si el default no es literal (p. ej. module_asset(...)), queda vacío:
            // el campo sigue siendo editable y el render usa su default inline.
            'default_asset' => $default ?? '',
        ];
    }

    /**
     * Campo de ENLACE EXTERNO (tipo url) a partir de un @msLink(...).
     *
     * Se guarda/edita como un texto plano (una URL), pero es neutro al idioma
     * (como los medios): el editor lo trata bajo MEDIA_LOCALE. El default inline
     * (segundo argumento) es la URL actual del blade.
     *
     * @return array<string, mixed>|null
     */
    private static function linkField(string $expr): ?array
    {
        [$key, $default, $opts] = self::parseArgs($expr);

        if ($key === null) {
            return null;
        }

        $path = explode('.', $key);

        return [
            'key' => $key,
            'page' => $opts['page'] ?? ($path[0] ?? 'general'),
            'group' => $opts['group'] ?? FieldNaming::group($path),
            'label' => $opts['label'] ?? FieldNaming::label($path),
            'type' => 'url',
            // Enlace externo: neutro al idioma (se edita una vez, bajo MEDIA_LOCALE).
            // Distingue estos enlaces de un campo url per-idioma como el de
            // @msPlain(..., ['type' => 'url']) (p. ej. un PDF distinto por idioma).
            'neutral' => true,
            'default' => $default ?? '',
        ];
    }

    /**
     * Campo de ENLACE A UNA PUBLICACIÓN del propio micrositio, a partir de la
     * expresión de argumentos de un @msPublicacion(...).
     *
     * No lleva valor por defecto: o hay una publicación elegida o no hay enlace.
     * Por eso su segundo argumento, si lo hay, es ya el array de opciones
     * (etiqueta, grupo, página) y no un default como en las demás directivas.
     *
     * Es neutro al idioma: la publicación es la misma en es/en/fr.
     *
     * @return array<string, mixed>|null
     */
    private static function publicacionField(string $expr): ?array
    {
        $args = self::splitArgs($expr);
        $key = isset($args[0]) ? self::literalArg($args[0]) : null;

        if ($key === null) {
            return null;
        }

        $opts = [];

        foreach (array_slice($args, 1) as $arg) {
            if (str_starts_with(ltrim($arg), '[')) {
                $i = 0;
                $opts = self::readOptions(ltrim($arg), $i);

                break;
            }
        }

        $path = explode('.', $key);

        return [
            'key' => $key,
            'page' => $opts['page'] ?? ($path[0] ?? 'general'),
            'group' => $opts['group'] ?? FieldNaming::group($path),
            'label' => $opts['label'] ?? FieldNaming::label($path),
            'type' => 'publicacion',
            'neutral' => true,
            'default' => '',
        ];
    }

    /**
     * Campos de una ACCIÓN (elemento clicable configurable) leyendo los
     * argumentos de la directiva. Solo separa la clave, la dirección de fábrica
     * y las opciones; los campos los arma accion().
     *
     * El segundo argumento puede ser la dirección de fábrica ('https://…') o ya
     * el array de opciones, porque muchas acciones nacen sin destino (una tarjeta
     * a la espera de que le asignen su publicación).
     *
     * @return array<int, array<string, mixed>>
     */
    private static function accionFields(string $expr): array
    {
        $args = self::splitArgs($expr);
        $key = isset($args[0]) ? self::literalArg($args[0]) : null;

        if ($key === null) {
            return [];
        }

        $default = isset($args[1]) ? self::literalArg($args[1]) : null;
        $opts = [];

        foreach (array_slice($args, 1) as $arg) {
            if (str_starts_with(ltrim($arg), '[')) {
                $i = 0;
                $opts = self::readOptions(ltrim($arg), $i);

                break;
            }
        }

        return self::accion($key, $default, $opts);
    }

    /**
     * Los cuatro campos de una acción a partir de sus piezas ya resueltas.
     *
     * Una acción es lo único que produce VARIOS campos: el destino de un elemento
     * no es un dato sino cuatro, y separarlos permite guardarlos con el mismo
     * mecanismo que todo lo demás (una fila por clave) en vez de inventar un
     * formato compuesto.
     *
     *     <key>.tipo     qué clase de destino (nada / publicación / dirección)
     *     <key>.pagina   cuál publicación
     *     <key>.url      qué dirección externa
     *     <key>.pestana  si abre en pestaña nueva
     *
     * La subclave de la publicación se llama '.pagina' y no '.publicacion'
     * porque es la que usa el proyecto de referencia, y conservar el nombre
     * permite reaprovechar su editor sin traducir claves.
     *
     * Los cuatro son neutros al idioma: a dónde lleva un botón es lo mismo en
     * es/en/fr. Todos llevan la marca 'accion' con la key base, que es lo que el
     * editor usa para volver a juntarlos en un solo bloque en pantalla.
     *
     * Es pública porque hay acciones que el escáner NO puede descubrir: las de un
     * elemento que se pinta dentro de un bucle, donde la clave se arma con la
     * variable del bucle y deja de ser un literal (el escáner lee tokens, no
     * ejecuta el blade). Esas se declaran a mano en el manifiesto del micrositio
     * llamando aquí, en lugar de copiar allí la forma de los cuatro campos: si
     * mañana una acción gana una quinta pieza, se añade en un solo sitio.
     *
     * @param  array<string, mixed>  $opts
     * @return array<int, array<string, mixed>>
     */
    public static function accion(string $key, ?string $default = null, array $opts = []): array
    {
        $path = explode('.', $key);
        $page = $opts['page'] ?? ($path[0] ?? 'general');
        $group = $opts['group'] ?? FieldNaming::group($path);
        $label = $opts['label'] ?? FieldNaming::label($path);

        // Base común: lo que comparten los cuatro campos de una misma acción.
        $base = [
            'page' => $page,
            'group' => $group,
            'neutral' => true,
            'accion' => $key,
            'accion_label' => $label,
        ];

        return [
            [...$base, 'key' => $key.'.tipo', 'type' => 'accion_tipo', 'label' => $label, 'default' => ''],
            [...$base, 'key' => $key.'.pagina', 'type' => 'publicacion', 'label' => 'Publicación', 'default' => ''],
            // La dirección de fábrica del blade es el default de este campo: si
            // nadie la cambia en el CMS, el enlace sigue apuntando ahí.
            [...$base, 'key' => $key.'.url', 'type' => 'url', 'label' => 'Dirección', 'default' => $default ?? ''],
            // Igual con la pestaña nueva: ['pestana' => true] en el blade es el
            // valor de fábrica, y quien edita puede desmarcarlo.
            [...$base, 'key' => $key.'.pestana', 'type' => 'accion_pestana', 'label' => 'Abrir en una pestaña nueva', 'default' => empty($opts['pestana']) ? '' : '1'],
        ];
    }

    /**
     * Extrae la expresión interna (entre paréntesis) de cada llamada a la
     * directiva indicada, respetando cadenas y paréntesis anidados.
     *
     * @return array<int, string>
     */
    private static function extractCalls(string $content, string $directive): array
    {
        $calls = [];
        $needle = '@'.$directive;
        $len = strlen($content);
        $pos = 0;

        while (($at = strpos($content, $needle, $pos)) !== false) {
            $i = $at + strlen($needle);

            // Salta espacios entre el nombre de la directiva y el '('.
            while ($i < $len && ctype_space($content[$i])) {
                $i++;
            }

            // Debe seguir un '(' (si no, es otra directiva con el mismo prefijo).
            if ($i >= $len || $content[$i] !== '(') {
                $pos = $at + strlen($needle);

                continue;
            }

            $expr = '';
            $depth = 0;
            $inStr = false;
            $quote = '';

            for ($j = $i; $j < $len; $j++) {
                $c = $content[$j];

                if ($inStr) {
                    $expr .= $c;

                    if ($c === '\\' && $j + 1 < $len) {
                        $expr .= $content[++$j];

                        continue;
                    }

                    if ($c === $quote) {
                        $inStr = false;
                    }

                    continue;
                }

                if ($c === "'" || $c === '"') {
                    $inStr = true;
                    $quote = $c;
                    $expr .= $c;

                    continue;
                }

                if ($c === '(') {
                    if (++$depth === 1) {
                        continue; // no incluyas el paréntesis exterior
                    }
                    $expr .= $c;

                    continue;
                }

                if ($c === ')') {
                    if (--$depth === 0) {
                        break; // fin de la llamada
                    }
                    $expr .= $c;

                    continue;
                }

                $expr .= $c;
            }

            $calls[] = $expr;
            $pos = $j + 1;
        }

        return $calls;
    }

    /**
     * Parsea la expresión de argumentos en [key, default, opts]. Devuelve null
     * en key/default cuando el argumento no es un literal de cadena.
     *
     * @return array{0: ?string, 1: ?string, 2: array<string, string>}
     */
    private static function parseArgs(string $expr): array
    {
        $args = self::splitArgs($expr);

        $key = isset($args[0]) ? self::literalArg($args[0]) : null;
        $default = isset($args[1]) ? self::literalArg($args[1]) : null;

        $opts = [];

        if (isset($args[2])) {
            $i = 0;
            $opts = self::readOptions($args[2], $i);
        }

        return [$key, $default, $opts];
    }

    /**
     * Divide la expresión de argumentos en sus argumentos de PRIMER NIVEL,
     * respetando cadenas, paréntesis y corchetes (para no partir por las comas
     * de un array de opciones o de una llamada anidada).
     *
     * @return array<int, string>
     */
    private static function splitArgs(string $expr): array
    {
        $args = [];
        $current = '';
        $depth = 0;
        $inStr = false;
        $quote = '';
        $len = strlen($expr);

        for ($i = 0; $i < $len; $i++) {
            $c = $expr[$i];

            if ($inStr) {
                $current .= $c;

                if ($c === '\\' && $i + 1 < $len) {
                    $current .= $expr[++$i];

                    continue;
                }

                if ($c === $quote) {
                    $inStr = false;
                }

                continue;
            }

            if ($c === "'" || $c === '"') {
                $inStr = true;
                $quote = $c;
                $current .= $c;

                continue;
            }

            if ($c === '(' || $c === '[') {
                $depth++;
            } elseif ($c === ')' || $c === ']') {
                $depth--;
            } elseif ($c === ',' && $depth === 0) {
                $args[] = $current;
                $current = '';

                continue;
            }

            $current .= $c;
        }

        if (trim($current) !== '') {
            $args[] = $current;
        }

        return $args;
    }

    /**
     * Valor de un argumento que es un literal de cadena COMPLETO, o null si es
     * una variable o una CONCATENACIÓN ('coverflow.'.$slide['key'].'.title').
     *
     * Quedarse con el trozo literal inicial de una concatenación sería peor que
     * no leer nada: produciría un campo fantasma en el CMS (clave 'coverflow.',
     * etiqueta vacía y repetida en cada marcador del bucle). Las claves de un
     * bucle se declaran a mano en el manifiesto del micrositio.
     */
    private static function literalArg(string $arg): ?string
    {
        $i = 0;
        $value = self::readStringLiteral($arg, $i);

        if ($value === null) {
            return null;
        }

        // El literal debe agotar el argumento: si sobra algo, había concatenación.
        return trim(substr($arg, $i)) === '' ? $value : null;
    }

    /**
     * Lee un literal de cadena ('...' o "...") en $i, avanzando $i. Devuelve la
     * cadena ya sin comillas ni escapes, o null si en $i no hay un literal.
     */
    private static function readStringLiteral(string $expr, int &$i): ?string
    {
        $len = strlen($expr);

        while ($i < $len && ctype_space($expr[$i])) {
            $i++;
        }

        if ($i >= $len || ($expr[$i] !== "'" && $expr[$i] !== '"')) {
            return null;
        }

        $quote = $expr[$i++];
        $value = '';

        for (; $i < $len; $i++) {
            $c = $expr[$i];

            if ($c === '\\' && $i + 1 < $len) {
                $next = $expr[$i + 1];
                // En comillas, sólo la comilla y la barra son escapes "reales";
                // el resto se conserva tal cual (suficiente para nuestros textos).
                $value .= ($next === $quote || $next === '\\') ? $next : $c.$next;
                $i++;

                continue;
            }

            if ($c === $quote) {
                $i++; // consume la comilla de cierre

                return $value;
            }

            $value .= $c;
        }

        return $value; // cadena sin cerrar: devuelve lo leído
    }

    /**
     * Lee un array de opciones ['k' => 'v', ...] en $i (best-effort, sólo pares
     * de literales con comillas simples).
     *
     * @return array<string, string>
     */
    private static function readOptions(string $expr, int &$i): array
    {
        $len = strlen($expr);

        while ($i < $len && ctype_space($expr[$i])) {
            $i++;
        }

        if ($i >= $len || $expr[$i] !== '[') {
            return [];
        }

        $rest = substr($expr, $i);
        $opts = [];

        if (preg_match_all("/'(\\w+)'\\s*=>\\s*'((?:[^'\\\\]|\\\\.)*)'/", $rest, $m, PREG_SET_ORDER)) {
            foreach ($m as $pair) {
                $opts[$pair[1]] = str_replace(["\\'", '\\\\'], ["'", '\\'], $pair[2]);
            }
        }

        return $opts;
    }

    /**
     * Lee la caché de disco si su sello coincide con $stamp; si no, null.
     *
     * @return array<int, array<string, mixed>>|null
     */
    private static function readCache(string $real, int $stamp): ?array
    {
        $file = self::cacheFile($real);

        try {
            $raw = @file_get_contents($file);
        } catch (Throwable) {
            return null;
        }

        if ($raw === false) {
            return null;
        }

        $data = json_decode($raw, true);

        if (! is_array($data) || ($data['stamp'] ?? null) !== $stamp || ! isset($data['fields'])) {
            return null;
        }

        return $data['fields'];
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     */
    private static function writeCache(string $real, int $stamp, array $fields): void
    {
        $dir = self::cacheDir();

        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            return; // sin caché no pasa nada: se re-escanea
        }

        $json = json_encode(
            ['stamp' => $stamp, 'fields' => $fields],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );

        if ($json === false) {
            return;
        }

        $file = self::cacheFile($real);
        $tmp = $file.'.'.getmypid().'.tmp';

        if (@file_put_contents($tmp, $json) !== false) {
            if (! @rename($tmp, $file)) {
                @file_put_contents($file, $json);
                @unlink($tmp);
            }
        }
    }

    private static function cacheDir(): string
    {
        return storage_path('framework/cache/microsites');
    }

    private static function cacheFile(string $real): string
    {
        return self::cacheDir().'/'.md5($real).'.json';
    }
}
