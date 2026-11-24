<?php

namespace App\Contenido;

use App\Contenido\Bloques\ContactoBloque;
use App\Contenido\Bloques\ImagenBloque;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Support\HtmlString;
use CasaDelPueblo\Sitio\Data\Catalogo;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * EL CUERPO DE UNA PUBLICACIÓN, LISTO PARA PINTAR (2026-10-26).
 *
 * El editor del panel guarda HTML con dos cosas que el navegador no sabe
 * pintar solas:
 *
 *   BLOQUES       una imagen con su colocación y su recorte (ImagenBloque) o un
 *                 botón de contacto (ContactoBloque). Se guardan como su
 *                 configuración, no como HTML: así cambiar el diseño de la
 *                 figura cambia TODAS las publicaciones a la vez.
 *   VÍNCULOS      {{ whatsapp }}, {{ correo }}, {{ youtube }}… insertados con
 *                 el desplegable del editor. Se resuelven AL PINTAR con lo que
 *                 diga el panel (General · Contacto y General · Redes): cambiar
 *                 el número lo cambia en todos los artículos.
 *
 * Y LO SANEA AL FINAL, entero. Es la única puerta de HTML escrito por personas
 * al sitio público: lo que no esté en la lista blanca de abajo no llega a la
 * página, venga del editor o de un bloque.
 */
class CuerpoRico
{
    /**
     * Los bloques que admite el editor de publicaciones, en el orden en que
     * salen en su panel lateral.
     *
     * @var array<int, class-string>
     */
    public const BLOQUES = [
        ImagenBloque::class,
        ContactoBloque::class,
    ];

    public static function html(?string $cuerpo): string
    {
        if (blank($cuerpo)) {
            return '';
        }

        $html = RichContentRenderer::make($cuerpo)
            ->customBlocks(self::BLOQUES)
            ->mergeTags(self::valoresDeVinculos())
            ->toUnsafeHtml();

        return self::sanea($html);
    }

    /**
     * Los vínculos para el desplegable del editor: clave => rótulo.
     *
     * @return array<string, string>
     */
    public static function etiquetasDeVinculos(): array
    {
        return array_map(
            static fn (array $vinculo): string => $vinculo['rotulo'],
            Catalogo::vinculosDeContacto(),
        );
    }

    /**
     * Cada vínculo como el ENLACE que se pinta. Una vía sin configurar (una red
     * con la dirección de fábrica) se pinta como su texto, sin enlace, en vez
     * de llevar a la portada de la red.
     *
     * @return array<string, \Closure(): HtmlString>
     */
    public static function valoresDeVinculos(): array
    {
        $valores = [];

        foreach (array_keys(Catalogo::vinculosDeContacto()) as $clave) {
            $valores[$clave] = static function () use ($clave): HtmlString {
                $vinculo = Catalogo::vinculo($clave);
                $texto = e($vinculo['texto']);

                if ($vinculo['url'] === '') {
                    return new HtmlString($texto);
                }

                $externo = $vinculo['externo'] ? ' target="_blank" rel="noopener noreferrer"' : '';

                return new HtmlString('<a href="'.e($vinculo['url']).'"'.$externo.'>'.$texto.'</a>');
            };
        }

        return $valores;
    }

    /**
     * La lista blanca. Es la de Filament (la que usa el panel) más lo que
     * necesitan los bloques: el botón que amplía una imagen y el target de los
     * enlaces que abren una red en otra pestaña.
     */
    private static function sanea(string $html): string
    {
        $config = (new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowAttribute('class', '*')
            ->allowAttribute('style', '*')
            ->allowAttribute('data-id', '*')
            ->allowAttribute('data-type', '*')
            ->allowAttribute('width', 'img')
            ->allowAttribute('height', 'img')
            ->allowAttribute('loading', 'img')
            ->allowAttribute('decoding', 'img')
            ->allowAttribute('target', 'a')
            ->allowAttribute('rel', 'a')
            ->allowAttribute('aria-hidden', 'span')
            ->allowElement('button', ['type', 'class', 'aria-label', 'data-zoom', 'data-zoom-alt'])
            ->withMaxInputLength(500000);

        return (new HtmlSanitizer($config))->sanitize($html);
    }
}
