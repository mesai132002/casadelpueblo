<?php

namespace CasaDelPueblo\Sitio\Http\Controllers;

use App\Models\Diapositiva;
use App\Models\Publicacion;
use App\Models\Solicitud;
use App\Models\User;
use CasaDelPueblo\Sitio\Data\Catalogo;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

/**
 * Las páginas del módulo. Controlador delgado: junta lo que la vista necesita
 * de la base y nada más. Los TEXTOS los pone la vista con las directivas @ms*.
 */
class SitioController extends Controller
{
    public function construccion(): View
    {
        return view('sitio::construccion');
    }

    /**
     * La portada: el sitio entero, en una página.
     *
     *   diapositivas   el carrusel (panel → Carrusel). Sin ninguna activa, la
     *                  banda no se pinta.
     *   noticias       las últimas publicadas (panel → Noticias y actividades):
     *                  la primera, destacada; las demás, en la lista.
     *   localidades    panel → Datos de la Casa → Localidades.
     *
     * El menú, el contacto, «Hoy»… los pone View\DatosDelSitio.
     */
    public function inicio(): View
    {
        return view('sitio::inicio', [
            'diapositivas' => self::seguro(fn () => Diapositiva::query()->visibles()->get(), 'diapositivas'),
            'noticias' => self::seguro(fn () => Publicacion::query()
                ->publicadas()
                ->latest('publicada_en')
                ->latest('id')
                ->limit((int) config('sitio.noticias_en_portada', 4))
                ->get(), 'publicaciones'),
            'localidades' => microsite_lista('datos.localidades', Catalogo::localidadesDeFabrica()),
            'temas' => Solicitud::TEMAS,
        ]);
    }

    /**
     * EL LABORATORIO DE DISEÑO (/experimentar-diseno). Página de trabajo, no
     * del sitio: la portada con otro diseño, sección por sección, con varias
     * propuestas para cada una. Ver la nota en routes/web.php.
     */
    public function laboratorio(): Response|RedirectResponse
    {
        return self::paginaDeTrabajo('sitio::laboratorio');
    }

    /**
     * LA MUESTRA DEL NUEVO DISEÑO (/experimentar-diseno/muestra): la portada
     * entera con lo ELEGIDO en el laboratorio, a todo el ancho de la pantalla,
     * para verla como se verá en el teléfono o en la computadora de verdad.
     * También es página de trabajo: misma puerta, mismo aislamiento, nada se
     * envía.
     *
     * ?ver-hoy=1 trata las últimas noticias como «de hoy», solo para ver lleno
     * el anuncio del teléfono cuando hoy no hay ninguna.
     */
    public function muestra(Request $request): Response|RedirectResponse
    {
        return self::paginaDeTrabajo('sitio::laboratorio-muestra', [
            'simularHoy' => $request->boolean('ver-hoy'),
            ...self::enlacesDeLaMuestra(),
        ]);
    }

    /**
     * LA MUESTRA DE «NOTICIAS Y ACTIVIDADES» (/experimentar-diseno/muestra/
     * noticias): el listado de /noticias con el nuevo diseño. Los mismos datos
     * que PublicacionController@index (filtro por tipo, 9 por página).
     */
    public function muestraNoticias(Request $request): Response|RedirectResponse
    {
        $tipos = self::seguro(fn () => Publicacion::tipos(), 'tipos_publicacion', []);
        $tipo = is_string($request->query('tipo')) ? (string) $request->query('tipo') : '';
        $tipo = array_key_exists($tipo, $tipos) ? $tipo : '';

        return self::paginaDeTrabajo('sitio::laboratorio-muestra-noticias', [
            'simularHoy' => $request->boolean('ver-hoy'),
            'publicaciones' => self::seguro(fn () => Publicacion::query()
                ->publicadas()
                ->when($tipo !== '', fn ($q) => $q->where('tipo', $tipo))
                ->latest('publicada_en')
                ->latest('id')
                ->paginate(config('sitio.publicaciones_por_pagina', 9))
                ->withQueryString(), 'publicaciones', new LengthAwarePaginator([], 0, 9)),
            'tipos' => $tipos,
            'tipoActivo' => $tipo,
            ...self::enlacesDeLaMuestra(),
        ]);
    }

    /**
     * LA MUESTRA DE UNA NOTICIA (/experimentar-diseno/muestra/noticias/{slug}):
     * la ficha de /noticias/{slug} con el nuevo diseño. 404 si no está publicada.
     */
    public function muestraNoticia(string $slug): Response|RedirectResponse
    {
        $publicacion = Publicacion::query()->publicadas()->where('slug', $slug)->first();

        abort_if($publicacion === null && auth()->check(), 404);

        return self::paginaDeTrabajo('sitio::laboratorio-muestra-noticia', [
            'publicacion' => $publicacion,
            'relacionadas' => $publicacion === null ? new Collection : Publicacion::query()
                ->publicadas()
                ->whereKeyNot($publicacion->getKey())
                ->latest('publicada_en')
                ->limit(3)
                ->get(),
            ...self::enlacesDeLaMuestra(),
        ]);
    }

    /**
     * Dentro de la muestra, la portada y las noticias se enlazan ENTRE SÍ (las
     * páginas de muestra), no con las del sitio. En el laboratorio, los de
     * siempre (y allí no se sale: laboratorio.js los detiene).
     *
     * @return array<string, mixed>
     */
    private static function enlacesDeLaMuestra(): array
    {
        return [
            'urlInicio' => route('sitio.laboratorio.muestra'),
            'urlNoticias' => route('sitio.laboratorio.muestra.noticias'),
            'urlNoticia' => static fn ($noticia): string => route('sitio.laboratorio.muestra.noticia', $noticia->slug),
        ];
    }

    /**
     * La puerta y los datos de las dos páginas de trabajo.
     *
     * SOLO CON SESIÓN DEL PANEL. Sin sesión, al login de /admin; Filament
     * devuelve aquí después de entrar (redirect()->intended()).
     *
     * LOS DATOS SON LOS DE LA PORTADA DE VERDAD —las mismas consultas de
     * inicio()— y los TEXTOS se leen por su clave con microsite_text() (lo
     * publicado en el panel, o el de fábrica): lo que se compara es el
     * contenido real dentro de la forma nueva. Aquí se arma también lo que
     * las vistas derivan de esos textos, para que las dos lo compartan.
     *
     * @param  array<string, mixed>  $extra
     */
    private static function paginaDeTrabajo(string $vista, array $extra = []): Response|RedirectResponse
    {
        $usuario = auth()->user();

        if (! $usuario instanceof User || ! array_key_exists((string) $usuario->rol, User::ROLES)) {
            return redirect()->guest(Filament::getPanel('admin')->getLoginUrl());
        }

        $direccion = trim(microsite_plain('datos.contacto.direccion', ''));
        $facebook = Catalogo::facebook();
        $correo = trim(microsite_plain('datos.contacto.correo', ''));
        $whatsapp = microsite_whatsapp();
        $temas = Solicitud::TEMAS;

        // Los textos: con formato en línea ($tx) o llanos ($tp, para atributos).
        $tx = static fn (string $clave): string => microsite_text($clave);
        $tp = static fn (string $clave): string => trim(html_entity_decode(strip_tags(microsite_plain($clave)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        // El titular grande, con su última palabra aparte (la que se subraya).
        $palabrasDelTitular = preg_split('/\s+/u', $tp('inicio.hero.titulo')) ?: [];
        $titularFinal = (string) array_pop($palabrasDelTitular);

        // Las seis tarjetas de Atención, con su ícono y el tema del formulario
        // que les corresponde (Solicitud::TEMAS va en el mismo orden).
        $tarjetas = [];
        foreach (['charla', 'brote', 'brujula', 'vecinos', 'estrella', 'familia'] as $i => $icono) {
            $n = $i + 1;
            $tarjetas[] = [
                'n' => $n,
                'icono' => $icono,
                'titulo' => $tx("inicio.atencion.t{$n}_titulo"),
                'texto' => $tx("inicio.atencion.t{$n}_texto"),
                'tema' => $temas[$i] ?? '',
            ];
        }

        $noticias = self::seguro(fn () => Publicacion::query()
            ->publicadas()
            ->latest('publicada_en')
            ->latest('id')
            ->limit(4)
            ->get(), 'publicaciones');

        // LO DE HOY (el anuncio de Noticias en el teléfono): las actividades
        // con fecha de hoy y las noticias publicadas hoy, por hora.
        $hoy = self::seguro(fn () => Publicacion::query()
            ->publicadas()
            ->where(function ($q): void {
                $q->whereDate('fecha_actividad', today())
                    ->orWhere(fn ($q) => $q->whereNull('fecha_actividad')->whereDate('publicada_en', today()));
            })
            ->orderByRaw('COALESCE(fecha_actividad, publicada_en)')
            ->limit(6)
            ->get(), 'publicaciones');

        if (($extra['simularHoy'] ?? false) && $hoy->isEmpty()) {
            $hoy = $noticias->take(3)->values();
        }

        return response()->view($vista, [
            'tx' => $tx,
            'tp' => $tp,
            'titularInicio' => implode(' ', $palabrasDelTitular),
            'titularFinal' => $titularFinal,
            // «Escucha · Orientación · Comunidad · Gestión» → cuatro piezas.
            'palabrasClave' => array_values(array_filter(array_map('trim', preg_split('/[·•|]/u', $tp('inicio.hero.palabras')) ?: []))),
            'tarjetas' => $tarjetas,
            'iconoDeTema' => static fn (string $tema): string => match ($tema) {
                'Atención ciudadana' => 'charla',
                'Campo y comunidades' => 'brote',
                'Orientación social' => 'brujula',
                'Participación vecinal' => 'vecinos',
                'Juventud' => 'estrella',
                'Mujeres y familias' => 'familia',
                default => 'mas',
            },
            // Las cinco secciones del menú: rótulo, ancla, ícono y el rótulo
            // corto (texto NUEVO) de las pestañas.
            'menu' => [
                ['clave' => 'general.menu.quienes', 'ancla' => 'quienes-somos', 'icono' => 'casa', 'corto' => 'Nosotros'],
                ['clave' => 'general.menu.atencion', 'ancla' => 'atencion-ciudadana', 'icono' => 'cuadros', 'corto' => 'Atención'],
                ['clave' => 'general.menu.gestion', 'ancla' => 'gestion-comunitaria', 'icono' => 'pin', 'corto' => 'Comunidades'],
                ['clave' => 'general.menu.noticias', 'ancla' => 'noticias', 'icono' => 'periodico', 'corto' => 'Noticias'],
                ['clave' => 'general.menu.contacto', 'ancla' => 'contacto', 'icono' => 'mensaje', 'corto' => 'Contacto'],
            ],
            // La fecha que manda en una noticia: la de la actividad, o la de publicación.
            'fechaDe' => static fn ($noticia) => $noticia->fecha_actividad ?? $noticia->publicada_en ?? $noticia->created_at,
            'mesCorto' => static fn ($fecha): string => $fecha ? rtrim(Str::lower($fecha->locale('es')->isoFormat('MMM')), '.') : '',
            'diapositivas' => self::seguro(fn () => Diapositiva::query()->visibles()->get(), 'diapositivas'),
            'noticias' => $noticias,
            'hoy' => $hoy,
            'localidades' => microsite_lista('datos.localidades', Catalogo::localidadesDeFabrica()),
            'temas' => $temas,
            'whatsapp' => $whatsapp,
            'whatsappOFormulario' => $whatsapp !== '' ? $whatsapp : '#escuchanos',
            // Contacto ya resuelto: '' = «Por confirmar» en la vista.
            'contacto' => [
                'direccion' => $direccion,
                'horarios' => trim(microsite_plain('datos.contacto.horarios', '')),
                'responsable' => trim(microsite_plain('datos.contacto.responsable', '')),
                'whatsapp' => Catalogo::whatsappLegible(),
                'facebook' => $facebook,
                'facebook_corto' => self::sinProtocolo($facebook),
                'correo' => $correo,
                // «Cómo llegar»: la búsqueda de la dirección en Google Maps (abre la app en el teléfono).
                'mapa' => $direccion === '' ? '' : 'https://www.google.com/maps/search/?api=1&query='
                    .rawurlencode($direccion.', Paso de Ovejas, Veracruz'),
            ],
            /*
             * LAS REDES de Contacto A, una por fila. Hoy solo existe Facebook en
             * «Datos de la Casa»; para sumar Instagram, TikTok o YouTube basta
             * con su campo en Datos y una fila aquí: el diseño ya les hace sitio.
             * Facebook sale siempre (vacío = «Por confirmar»); las demás, solo
             * si tienen dirección.
             */
            'redes' => [
                ['clave' => 'facebook', 'rotulo' => 'Facebook', 'icono' => 'red', 'url' => $facebook, 'valor' => self::sinProtocolo($facebook), 'siempre' => true],
            ],
            'rotulosDeContacto' => Catalogo::filasDeContacto(),
            // Los enlaces a la portada y a las noticias: los del sitio; la muestra
            // los cambia por los suyos (enlacesDeLaMuestra()).
            'urlInicio' => url('/'),
            'urlNoticias' => route('noticias.index'),
            'urlNoticia' => static fn ($noticia): string => route('noticias.show', $noticia->slug),
            // Lo propio de cada página (va al final: gana sobre lo de arriba).
            ...$extra,
        ])
            // Ni el buscador ni el caché compartido: es una página de trabajo.
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'private, no-store');
    }

    private static function sinProtocolo(string $url): string
    {
        return $url === '' ? '' : (string) preg_replace('#^https?://(www\.)?#i', '', rtrim($url, '/'));
    }

    /**
     * Una consulta que NO puede tumbar la portada: con una base sin migrar (o a
     * medio importar en el servidor) la sección se queda vacía en vez de dar
     * un error 500. La página sigue entera con sus textos de fábrica.
     */
    private static function seguro(callable $consulta, string $tabla, mixed $siFalla = null): mixed
    {
        try {
            if (! Schema::hasTable($tabla)) {
                return $siFalla ?? new Collection;
            }

            return $consulta();
        } catch (Throwable) {
            return $siFalla ?? new Collection;
        }
    }
}
