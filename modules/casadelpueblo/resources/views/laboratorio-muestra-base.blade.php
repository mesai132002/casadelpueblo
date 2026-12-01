<!DOCTYPE html>
<html lang="es-MX">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>@yield('titulo', 'Muestra del nuevo diseño') · La Casa del Pueblo</title>
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#7B1428">
<link rel="icon" href="{{ module_asset('casadelpueblo', 'imagenes/favicon.svg') }}" type="image/svg+xml">
{{-- Solo las letras elegidas: Plaza (Alegreya + Atkinson Hyperlegible). --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Alegreya:ital,wght@0,500;0,700;0,800;1,500;1,700&family=Atkinson+Hyperlegible:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ module_asset('casadelpueblo', 'css/laboratorio.css') }}">
</head>
{{--
    EL MOLDE DE LAS PÁGINAS DE MUESTRA (la portada y las noticias con el
    nuevo diseño). La tira gris de arriba es del laboratorio, no del diseño.

    · El marco ocupa toda la pantalla: sus @container responden como @media.
    · data-lab-inicio: a dónde va un ancla (#contacto…) que no está en esta
      página, por ejemplo el menú desde una noticia → la portada de muestra.
    · Los enlaces entre páginas de muestra SÍ navegan; los demás no salen
      (laboratorio.js §2). Nada se envía.
--}}
<body class="lab lab--muestra" data-lab-muestra data-vista="escritorio" data-letras="plaza" data-tema="claro" data-marcas="no">

<div class="lab-tira">
  <a class="lab-tira__volver" href="{{ route('sitio.laboratorio') }}">← Laboratorio</a>
  <p class="lab-tira__nombre">Muestra · @yield('nombre') <small>· no se envía nada</small></p>
  <nav class="lab-tira__paginas" aria-label="Páginas de la muestra">
    <a href="{{ route('sitio.laboratorio.muestra') }}" @if (request()->routeIs('sitio.laboratorio.muestra')) aria-current="page" @endif>Portada</a>
    <a href="{{ route('sitio.laboratorio.muestra.noticias') }}" @if (request()->routeIs('sitio.laboratorio.muestra.noticias', 'sitio.laboratorio.muestra.noticia')) aria-current="page" @endif>Noticias</a>
  </nav>
  <div class="lab-grupo" role="group" aria-label="Tema">
    <button type="button" data-lab-tema="claro" aria-pressed="true">Claro</button>
    <button type="button" data-lab-tema="oscuro" aria-pressed="false">Oscuro</button>
  </div>
  <div class="lab-grupo">
    <button type="button" data-lab-marcas aria-pressed="false">Marcar textos nuevos</button>
  </div>
  @yield('tira-extra')
</div>

<div class="lab-marco lab-marco--muestra" data-lab-marco data-lab-inicio="{{ route('sitio.laboratorio.muestra') }}">
  <div class="cp">
    @include('sitio::laboratorio.barra-b')
    @yield('contenido')
    @include('sitio::laboratorio.pie-a')
  </div>
</div>

{{-- El visor (imágenes del carrusel y de las noticias), encima de todo. --}}
<div class="cp">@include('sitio::laboratorio.visor')</div>

<div class="lab-toast" role="status" aria-live="polite" data-lab-toast hidden></div>
<script src="{{ module_asset('casadelpueblo', 'js/laboratorio.js') }}" defer></script>
</body>
</html>
