<?php

namespace CasaDelPueblo\Sitio\Cms;

use App\Microsites\MicrositeContentResolver;
use App\Models\Sitio;

/**
 * LA PALETA DEL SITIO: los cuatro colores que se cambian en panel → Superadmin
 * → Apariencia (App\Filament\Pages\Apariencia). La misma idea que en el otro
 * sitio de este servidor, con los colores de La Casa del Pueblo.
 *
 * La hoja (casadelpueblo.css §1) no escribe los colores en cada regla: usa las
 * variables --guinda, --guinda-d, --oro, --sec… Esta clase las PISA desde el
 * molde (layouts/app.blade.php, justo después de la hoja) cuando alguien
 * guardó otra paleta. Sin cambios no emite nada: el sitio queda tal cual.
 *
 * DÓNDE SE GUARDA: en `sitios.ajustes['paleta']`, no en `contenidos_sitio`.
 * No es contenido sino configuración: no tiene borrador ni «Publicar», se
 * guarda y se ve. Viaja al servidor con la tabla `sitios` (sitio:respaldar /
 * sitio:servidor), y vuelve de él con «Descargar datos».
 *
 * Al guardar se revisa el CONTRASTE de los pares que de verdad se pintan uno
 * sobre otro (CONTRASTES): no impide guardar, pero avisa.
 */
class Paleta
{
    /**
     * Los cuatro colores que se eligen: clave → [de fábrica, nombre, para qué].
     * Los de fábrica son los del boceto: mientras nadie los cambie, el sitio no
     * se mueve ni un tono.
     *
     * @var array<string, array{0: string, 1: string, 2: string}>
     */
    public const COLORES = [
        'guinda' => ['#A71930', 'Guinda', 'Titulares, botones como «Siguiente», las fechas, el anuncio «Hoy», etiquetas y enlaces. Es el color que manda.'],
        'guinda-oscuro' => ['#7B1428', 'Guinda oscuro', 'La portada, el menú del teléfono, las cabeceras de las noticias y el pie.'],
        'oro' => ['#D8B56D', 'Dorado', 'Acento: «Contáctanos», la cita, el subrayado del titular, el papel picado y los íconos.'],
        'fondo-claro' => ['#F3F1EF', 'Fondo claro', 'El fondo de las secciones claras que alternan con el blanco (carrusel, Atención, Noticias, el formulario).'],
    ];

    /** El texto oscuro del botón dorado (fijo en la hoja: --sobre-oro). */
    public const SOBRE_ORO = '#2C2312';

    /** El fondo del tema oscuro (fijo en la hoja). */
    public const FONDO_OSCURO = '#1D1A19';

    /**
     * Tonos que cuelgan de un color elegido: [color base, cuánto blanco lleva]
     * (0 = el color tal cual, 1 = blanco). Se calculan aquí y no en el navegador
     * (color-mix() todavía falta en teléfonos viejos, y sin él el texto claro de
     * la portada se quedaría sin color).
     */
    private const DERIVADOS = [
        // El texto claro sobre el guinda oscuro (portada, cabeceras, pie).
        'sobre-guinda-suave' => ['guinda', 0.905],
        'sobre-guinda-tenue' => ['guinda', 0.78],
        // El guinda de los titulares en el TEMA OSCURO (más claro, para leerse).
        'guinda-claro' => ['guinda', 0.30],
    ];

    /**
     * Los derivados TAL COMO están hoy en la hoja. Mientras su color base no se
     * toque, se emiten estos y no los calculados (que se parecen, pero no son
     * idénticos): tener esta pantalla no cambia ni un tono del diseño.
     */
    private const ORIGINALES = [
        'sobre-guinda-suave' => '#F6E9EC',
        'sobre-guinda-tenue' => '#E9CFD4',
        'guinda-claro' => '#D6475D',
        'sombra' => '43,10,18',
    ];

    /**
     * Los pares que de verdad se pintan uno sobre otro: [frente, fondo, mínimo,
     * dónde]. Una clave es un color de la paleta (o un derivado); si no, un
     * hexadecimal fijo. 4.5:1 es el mínimo para texto normal; 3:1, para texto
     * grande e íconos.
     *
     * @var array<int, array{0: string, 1: string, 2: float, 3: string}>
     */
    public const CONTRASTES = [
        ['guinda', '#FFFFFF', 4.5, 'Titulares y textos guinda sobre blanco'],
        ['guinda', 'fondo-claro', 4.5, 'Textos guinda sobre las secciones claras'],
        ['#FFFFFF', 'guinda', 4.5, 'Texto blanco en los botones guinda, las fechas y «Hoy»'],
        ['#FFFFFF', 'guinda-oscuro', 4.5, 'Texto blanco en la portada, las cabeceras y el pie'],
        ['oro', 'guinda-oscuro', 4.5, 'Dorado sobre el guinda oscuro (el lugar, las migas, los títulos del pie)'],
        [self::SOBRE_ORO, 'oro', 4.5, 'Texto del botón dorado'],
        ['oro', 'guinda', 3.0, 'Íconos dorados dentro de los recuadros guinda'],
        ['oro', self::FONDO_OSCURO, 4.5, 'Tema oscuro: textos de acento dorados'],
        ['guinda-claro', self::FONDO_OSCURO, 3.0, 'Tema oscuro: titulares guinda'],
    ];

    /**
     * Los colores guardados, completados con los de fábrica.
     *
     * @return array<string, string> clave → #RRGGBB
     */
    public static function deSitio(?Sitio $sitio): array
    {
        $guardados = is_array($sitio?->ajustes['paleta'] ?? null) ? $sitio->ajustes['paleta'] : [];

        return self::completa($guardados);
    }

    /**
     * Una paleta cualquiera (la del formulario, a medio elegir) completada con
     * los de fábrica: lo que no es un hexadecimal válido, de fábrica.
     *
     * @param  array<string, mixed>  $colores
     * @return array<string, string>
     */
    public static function completa(array $colores): array
    {
        $resultado = [];

        foreach (self::COLORES as $clave => [$defecto]) {
            $valor = $colores[$clave] ?? null;
            $resultado[$clave] = self::esHex($valor) ? self::largo((string) $valor) : $defecto;
        }

        return $resultado;
    }

    /** ¿Hay algún color distinto del de fábrica? */
    public static function tieneCambios(array $colores): bool
    {
        foreach (self::completa($colores) as $clave => $hex) {
            if ($hex !== self::COLORES[$clave][0]) {
                return true;
            }
        }

        return false;
    }

    /**
     * El bloque <style> del sitio activo, para el molde. Vacío si nadie cambió
     * nada (lo normal).
     */
    public static function estilo(): string
    {
        $colores = self::deSitio(app(MicrositeContentResolver::class)->sitioActivo());

        if (! self::tieneCambios($colores)) {
            return '';
        }

        $vars = self::variables($colores);
        $claro = [];

        foreach (['--guinda', '--guinda-relleno', '--guinda-texto', '--guinda-d', '--oro', '--sec', '--sobre-guinda-suave', '--sobre-guinda-tenue', '--sombra'] as $nombre) {
            $claro[] = $nombre.':'.$vars[$nombre];
        }

        // En el tema oscuro, la hoja cambia el guinda de los titulares por uno
        // más claro (y el fondo claro por uno oscuro, que aquí no se toca): se
        // repite su misma regla con el guinda claro de ESTA paleta.
        $oscuro = '--guinda:'.$vars['--guinda-claro'];

        return '<style>:root{'.implode(';', $claro).'}'
            .'@media (prefers-color-scheme:dark){:root:not([data-theme="light"]){'.$oscuro.'}}'
            .':root[data-theme="dark"]{'.$oscuro.'}</style>';
    }

    /**
     * Las variables CSS finales.
     *
     * @param  array<string, string>  $colores  completos (deSitio / completa)
     * @return array<string, string>
     */
    public static function variables(array $colores): array
    {
        $colores = self::completa($colores);
        $tocado = static fn (string $clave): bool => $colores[$clave] !== self::COLORES[$clave][0];

        $vars = [
            '--guinda' => $colores['guinda'],
            '--guinda-relleno' => $colores['guinda'],
            '--guinda-texto' => $colores['guinda'],
            '--guinda-d' => $colores['guinda-oscuro'],
            '--oro' => $colores['oro'],
            '--sec' => $colores['fondo-claro'],
        ];

        foreach (self::DERIVADOS as $nombre => [$base, $blanco]) {
            $vars['--'.$nombre] = $tocado($base) ? self::mezcla($colores[$base], '#FFFFFF', $blanco) : self::ORIGINALES[$nombre];
        }

        // La sombra: el guinda oscuro, muy oscurecido, como r,g,b para rgba().
        [$r, $g, $b] = self::rgb($colores['guinda-oscuro']);
        $vars['--sombra'] = $tocado('guinda-oscuro')
            ? implode(',', [(int) round($r * 0.35), (int) round($g * 0.35), (int) round($b * 0.35)])
            : self::ORIGINALES['sombra'];

        return $vars;
    }

    /**
     * El color que se pinta para una clave de CONTRASTES: un color de la
     * paleta, un derivado (guinda-claro) o un hexadecimal fijo.
     *
     * @param  array<string, string>  $colores
     */
    public static function color(string $clave, array $colores): string
    {
        if (isset($colores[$clave])) {
            return $colores[$clave];
        }

        $vars = self::variables($colores);

        return $vars['--'.$clave] ?? $clave;
    }

    /**
     * Cada par de CONTRASTES con su razón, para la pantalla.
     *
     * @param  array<string, string>  $colores
     * @return array<int, array{descripcion: string, razon: float, minimo: float, cumple: bool}>
     */
    public static function revision(array $colores): array
    {
        $colores = self::completa($colores);
        $filas = [];

        foreach (self::CONTRASTES as [$frente, $fondo, $minimo, $descripcion]) {
            $razon = self::contraste(self::color($frente, $colores), self::color($fondo, $colores));
            $filas[] = ['descripcion' => $descripcion, 'razon' => $razon, 'minimo' => $minimo, 'cumple' => $razon >= $minimo];
        }

        return $filas;
    }

    /**
     * Los pares que NO llegan a su mínimo, como avisos legibles.
     *
     * @param  array<string, string>  $colores
     * @return array<int, string>
     */
    public static function avisosDeContraste(array $colores): array
    {
        $avisos = [];

        foreach (self::revision($colores) as $fila) {
            if (! $fila['cumple']) {
                $avisos[] = sprintf('%s: %.1f:1 (mínimo %.1f:1).', $fila['descripcion'], $fila['razon'], $fila['minimo']);
            }
        }

        return $avisos;
    }

    /** Razón de contraste de la WCAG: de 1 (iguales) a 21 (negro sobre blanco). */
    public static function contraste(string $hexA, string $hexB): float
    {
        $a = self::luminancia($hexA);
        $b = self::luminancia($hexB);

        return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
    }

    public static function esHex(mixed $valor): bool
    {
        return is_string($valor) && preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i', trim($valor)) === 1;
    }

    /** #abc → #AABBCC, en mayúsculas. */
    private static function largo(string $hex): string
    {
        [$r, $g, $b] = self::rgb($hex);

        return sprintf('#%02X%02X%02X', $r, $g, $b);
    }

    /** $a con una proporción $t de $b (0 = $a, 1 = $b). */
    private static function mezcla(string $a, string $b, float $t): string
    {
        $x = self::rgb($a);
        $y = self::rgb($b);

        return sprintf(
            '#%02X%02X%02X',
            (int) round($x[0] * (1 - $t) + $y[0] * $t),
            (int) round($x[1] * (1 - $t) + $y[1] * $t),
            (int) round($x[2] * (1 - $t) + $y[2] * $t),
        );
    }

    /** Luminancia relativa (WCAG 2.1). */
    private static function luminancia(string $hex): float
    {
        $canales = [];

        foreach (self::rgb($hex) as $canal) {
            $c = $canal / 255;
            $canales[] = $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }

        return 0.2126 * $canales[0] + 0.7152 * $canales[1] + 0.0722 * $canales[2];
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private static function rgb(string $hex): array
    {
        $hex = ltrim(trim($hex), '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        return [(int) hexdec(substr($hex, 0, 2)), (int) hexdec(substr($hex, 2, 2)), (int) hexdec(substr($hex, 4, 2))];
    }
}
