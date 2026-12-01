<!DOCTYPE html>
<html lang="es-MX">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
{{--
    EL TÍTULO Y LA DESCRIPCIÓN PARA GOOGLE. La portada usa los del panel
    (Contenido del sitio → General · Google); una página interior da su propio
    título (sección «titulo») y aquí se le añade « · La Casa del Pueblo».
--}}
@hasSection('titulo')
<title>@yield('titulo') · La Casa del Pueblo</title>
@else
<title>@msPlain('general.seo.titulo', 'La Casa del Pueblo en Paso de Ovejas, Veracruz', ['group' => 'General · Google', 'label' => 'Título de la pestaña y de Google'])</title>
@endif
@hasSection('descripcion')
<meta name="description" content="@yield('descripcion')">
@else
<meta name="description" content="@msPlain('general.seo.descripcion', 'Conoce La Casa del Pueblo en Paso de Ovejas. Un espacio de atención, orientación, participación y gestión comunitaria.', ['group' => 'General · Google', 'label' => 'Descripción en Google (una o dos frases)'])">
@endif
@php
    // Search Console por «Etiqueta HTML»: vale pegar la etiqueta entera o solo
    // el código; se queda con lo de content="…".
    $verificacion = trim(microsite_plain('general.seo.google_verificacion', ''));
    if (preg_match('/content\s*=\s*["\']([^"\']+)["\']/i', $verificacion, $coincide) === 1) {
        $verificacion = $coincide[1];
    }
    $verificacion = (string) preg_replace('/[^A-Za-z0-9_\-]/', '', $verificacion);

    // La tarjeta al compartir el enlace: la portada de la ficha si la página
    // trae una (sección imagen_social) o la del panel (General · Google y redes).
    $imagenSocial = trim($__env->yieldContent('imagen_social'));
    $imagenSocial = $imagenSocial !== '' ? $imagenSocial : microsite_media('general.seo.imagen');
@endphp
@if ($verificacion !== '')
<meta name="google-site-verification" content="{{ $verificacion }}">
@endif
<link rel="canonical" href="{{ url()->current() }}">
<meta name="theme-color" content="{{ \CasaDelPueblo\Sitio\Cms\Paleta::deSitio(app(\App\Microsites\MicrositeContentResolver::class)->sitioActivo())['guinda-oscuro'] }}">
<link rel="icon" href="{{ module_asset('casadelpueblo', 'imagenes/favicon.svg') }}" type="image/svg+xml">
@hasSection('titulo')
<meta property="og:title" content="@yield('titulo') · La Casa del Pueblo">
@else
<meta property="og:title" content="{{ microsite_plain('general.seo.titulo', 'La Casa del Pueblo en Paso de Ovejas, Veracruz') }}">
@endif
<meta property="og:description" content="@msPlain('general.seo.compartir', 'Aquí tu voz cuenta. Escucha, orientación, comunidad y gestión.', ['group' => 'General · Google', 'label' => 'Texto al compartir el enlace en WhatsApp o Facebook'])">
<meta property="og:type" content="website">
<meta property="og:locale" content="es_MX">
<meta property="og:url" content="{{ url()->current() }}">
@if ($imagenSocial !== '')
<meta property="og:image" content="{{ url($imagenSocial) }}">
<meta name="twitter:card" content="summary_large_image">
@endif
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Organization',
    'name' => 'La Casa del Pueblo',
    'description' => microsite_plain('general.seo.descripcion', 'Conoce La Casa del Pueblo en Paso de Ovejas. Un espacio de atención, orientación, participación y gestión comunitaria.'),
    'areaServed' => 'Paso de Ovejas, Veracruz, México',
    'url' => url('/'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
{{-- Las letras del diseño nuevo, «Plaza» (las elegidas en el laboratorio):
     Alegreya para los titulares y Atkinson Hyperlegible, hecha para leerse
     fácil, para el texto. De Google Fonts, como antes. Pendiente: servirlas
     desde el propio sitio (ver el reporte). --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Alegreya:ital,wght@0,500;0,700;0,800;1,500;1,700&family=Atkinson+Hyperlegible:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ module_asset('casadelpueblo', 'css/casadelpueblo.css') }}">
{{-- Los colores elegidos en panel → Superadmin → Apariencia, si alguien cambió
     alguno (CasaDelPueblo\Sitio\Cms\Paleta). Sin cambios no emite nada. --}}
{!! \CasaDelPueblo\Sitio\Cms\Paleta::estilo() !!}
{{-- La alineación de cada texto elegida en el panel. Sin cambios, nada. --}}
{!! microsite_alineaciones_css() !!}
@stack('cabeza')
</head>
{{--
    EL MOLDE DE TODAS LAS PÁGINAS. id="arriba": a donde lleva «Arriba» del pie.

    · La barra (partials/barra) y el pie (partials/pie) reciben sus datos de la
      página (View\DatosDelSitio).
    · Una página con @section('obra') (el aviso de obra) enseña la barra sin
      menú y el pie sin secciones ni enlaces que lleven a donde no hay nada.
--}}
<body id="arriba">
<a class="salto" href="#contenido">Ir al contenido</a>

@include('sitio::partials.barra')

<main id="contenido">
    @yield('contenido')
</main>

@include('sitio::partials.pie')

{{-- EL VISOR: una imagen en grande (las del carrusel con su título, su
     descripción y su botón; la portada y las figuras de una noticia). <dialog>
     nativo: Esc lo cierra y el foco vuelve a quien lo abrió. Lo llena
     casadelpueblo.js §4. --}}
<dialog class="cp-visor" data-cp-visor aria-labelledby="cp-visor-titulo">
    <button type="button" class="cp-visor__cerrar" data-cp-visor-cerrar aria-label="Cerrar la imagen">@include('sitio::partials.icono', ['i' => 'cerrar'])</button>
    <img class="cp-visor__img" alt="" data-cp-visor-img>
    <div class="cp-visor__texto">
        <h2 class="cp-visor__titulo" id="cp-visor-titulo" data-cp-visor-titulo></h2>
        <p class="cp-visor__descripcion" data-cp-visor-descripcion></p>
        <a class="cp-boton cp-boton--oro" href="#" data-cp-visor-destino hidden></a>
    </div>
</dialog>

<script src="{{ module_asset('casadelpueblo', 'js/casadelpueblo.js') }}" defer></script>
@stack('scripts')
</body>
</html>
