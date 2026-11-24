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
<meta name="theme-color" content="#7B1428">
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
{{-- Las letras del boceto (Fraunces y Nunito Sans), de Google Fonts como en
     el boceto. Pendiente: servirlas desde el propio sitio (ver el reporte). --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,800&family=Nunito+Sans:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ module_asset('casadelpueblo', 'css/casadelpueblo.css') }}">
{{-- La alineación de cada texto elegida en el panel. Sin cambios, nada. --}}
{!! microsite_alineaciones_css() !!}
@stack('cabeza')
</head>
<body>
<a class="salto" href="#contenido">Ir al contenido</a>

@include('sitio::partials.barra')

<main id="contenido">
    @yield('contenido')
</main>

@include('sitio::partials.pie')

{{-- El visor de imágenes (carrusel y figuras de las noticias). Vacío hasta
     que alguien pulsa una imagen: lo llena casadelpueblo.js. --}}
<dialog class="visor" id="visor" aria-labelledby="visor-titulo">
    <button type="button" class="visor__cerrar" data-visor-cerrar aria-label="Cerrar la imagen">×</button>
    <img class="visor__img" alt="" data-visor-img>
    <div class="visor__texto">
        <h2 class="visor__titulo" id="visor-titulo" data-visor-titulo></h2>
        <p class="visor__descripcion" data-visor-descripcion></p>
        <a class="btn p" href="#" data-visor-destino hidden></a>
    </div>
</dialog>

<script src="{{ module_asset('casadelpueblo', 'js/casadelpueblo.js') }}" defer></script>
@stack('scripts')
</body>
</html>
