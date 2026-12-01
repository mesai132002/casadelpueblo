<?php

namespace CasaDelPueblo\Sitio\View;

use App\Models\Publicacion;
use CasaDelPueblo\Sitio\Data\Catalogo;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

/**
 * LO QUE TODAS LAS PÁGINAS DEL SITIO NECESITAN y no es un texto suelto: el
 * menú, el WhatsApp, los datos de contacto ya resueltos, las fechas de las
 * noticias y, en la portada y el listado, lo de «Hoy».
 *
 * Se engancha a las PÁGINAS (SitioServiceProvider::boot), no a las parciales:
 * el molde (layouts/app) y sus parciales (barra, pie) reciben los datos de la
 * página que los usa. Así se calcula una vez por página.
 *
 * Los TEXTOS no salen de aquí: los pone cada vista con sus directivas @ms*.
 */
class DatosDelSitio
{
    /** Las páginas que se componen aquí. */
    public const VISTAS = [
        'sitio::inicio',
        'sitio::noticias.index',
        'sitio::noticias.show',
        'sitio::aviso-de-privacidad',
        'sitio::construccion',
    ];

    /** Las que enseñan el anuncio «Hoy». */
    private const CON_HOY = ['sitio::inicio', 'sitio::noticias.index'];

    public function compose(View $view): void
    {
        // En la portada, el menú son anclas (#contacto); en las demás páginas
        // llevan a la portada y a su sección (/#contacto).
        $enPortada = request()->routeIs('sitio.inicio', 'sitio.preview.inicio');
        $ancla = static fn (string $seccion): string => ($enPortada ? '' : url('/')).'#'.$seccion;

        $direccion = trim(microsite_plain('datos.contacto.direccion', ''));
        $facebook = Catalogo::facebook();
        $correo = trim(microsite_plain('datos.contacto.correo', ''));
        $whatsapp = microsite_whatsapp();

        $view->with([
            'enPortada' => $enPortada,
            'ancla' => $ancla,

            /*
             * Las cinco secciones del menú: su rótulo (panel → Contenido del
             * sitio → General · Menú), su ancla y su ícono. Los rótulos se
             * DECLARAN en partials/barra.blade.php; aquí solo se recorren.
             */
            'menu' => [
                ['clave' => 'general.menu.quienes', 'ancla' => 'quienes-somos', 'icono' => 'casa'],
                ['clave' => 'general.menu.atencion', 'ancla' => 'atencion-ciudadana', 'icono' => 'cuadros'],
                ['clave' => 'general.menu.gestion', 'ancla' => 'gestion-comunitaria', 'icono' => 'pin'],
                ['clave' => 'general.menu.noticias', 'ancla' => 'noticias', 'icono' => 'periodico'],
                ['clave' => 'general.menu.contacto', 'ancla' => 'contacto', 'icono' => 'mensaje'],
            ],

            // WhatsApp (Datos de la Casa) o, mientras no haya número, el formulario.
            'whatsapp' => $whatsapp,
            'whatsappOFormulario' => $whatsapp !== '' ? $whatsapp : $ancla('escuchanos'),

            // Contacto ya resuelto (Datos de la Casa): '' = «Por confirmar».
            'contacto' => [
                'direccion' => $direccion,
                'horarios' => trim(microsite_plain('datos.contacto.horarios', '')),
                'responsable' => trim(microsite_plain('datos.contacto.responsable', '')),
                'whatsapp' => Catalogo::whatsappLegible(),
                'facebook' => $facebook,
                'facebook_corto' => self::sinProtocolo($facebook),
                'correo' => $correo,
                // «Cómo llegar»: la dirección en Google Maps (abre la app en el teléfono).
                'mapa' => self::mapa($direccion),
            ],

            /*
             * LAS REDES de Contacto, una por fila. Hoy solo existe Facebook en
             * «Datos de la Casa»; para sumar Instagram, TikTok o YouTube basta
             * con su campo en Datos (ContentSchema::camposDeDatos) y una fila
             * aquí: la rejilla de botones se reparte sola. Facebook sale siempre
             * (vacío = «Por confirmar»); las demás, solo con dirección.
             */
            'redes' => [
                ['clave' => 'facebook', 'rotulo' => 'Facebook', 'icono' => 'red', 'url' => $facebook, 'valor' => self::sinProtocolo($facebook), 'siempre' => true],
            ],
            'rotulosDeContacto' => Catalogo::filasDeContacto(),

            // La fecha que manda en una noticia: la de la actividad o la de publicación.
            'fechaDe' => static fn ($noticia) => $noticia->fecha_actividad ?? $noticia->publicada_en ?? $noticia->created_at,
            'mesCorto' => static fn ($fecha): string => $fecha ? rtrim(Str::lower($fecha->locale('es')->isoFormat('MMM')), '.') : '',
        ]);

        if (in_array($view->name(), self::CON_HOY, true)) {
            $view->with('hoy', self::deHoy());
        }
    }

    /**
     * LO DE HOY (el anuncio «Hoy»): las actividades con fecha de hoy y las
     * noticias publicadas hoy, por hora. Con la base a medias, nada.
     *
     * @return Collection<int, Publicacion>
     */
    public static function deHoy(): Collection
    {
        try {
            if (! Schema::hasTable('publicaciones')) {
                return new Collection;
            }

            return Publicacion::query()
                ->publicadas()
                ->where(function ($q): void {
                    $q->whereDate('fecha_actividad', today())
                        ->orWhere(fn ($q) => $q->whereNull('fecha_actividad')->whereDate('publicada_en', today()));
                })
                ->orderByRaw('COALESCE(fecha_actividad, publicada_en)')
                ->limit(6)
                ->get();
        } catch (Throwable) {
            return new Collection;
        }
    }

    /** Un lugar en Google Maps (en Paso de Ovejas), o '' sin lugar. */
    public static function mapa(?string $lugar): string
    {
        $lugar = trim((string) $lugar);

        return $lugar === '' ? '' : 'https://www.google.com/maps/search/?api=1&query='
            .rawurlencode($lugar.', Paso de Ovejas, Veracruz');
    }

    private static function sinProtocolo(string $url): string
    {
        return $url === '' ? '' : (string) preg_replace('#^https?://(www\.)?#i', '', rtrim($url, '/'));
    }
}
