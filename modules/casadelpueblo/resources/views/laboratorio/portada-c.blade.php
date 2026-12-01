{{-- PORTADA C · Con foto. La PRIMERA imagen del carrusel (panel → Carrusel)
     es la cara de la portada; sin ninguna, el dibujo del sitio.
     → WhatsApp o #escuchanos · #escuchanos --}}
@php($foto = $diapositivas->first())
<section class="cp-portada cp-portada--c" data-cp-ancla="inicio">
  <div class="cp-portada__rejilla">
    <figure class="cp-portada__foto">
      @if ($foto)
        <img src="{{ $foto->urlDeImagen() }}" alt="{{ $foto->texto_alternativo ?: $foto->titulo }}" decoding="async">
        <figcaption>{{ $foto->titulo }}</figcaption>
      @else
        <span class="cp-hueco">@include('sitio::laboratorio.icono', ['i' => 'casa'])</span>
      @endif
    </figure>
    <div class="cp-portada__texto">
      <p class="cp-portada__lugar">@include('sitio::laboratorio.icono', ['i' => 'pin']){!! $tx('general.marca.lugar') !!}</p>
      <h1 class="cp-portada__titulo">{!! $tx('inicio.hero.titulo') !!}</h1>
      <p class="cp-portada__entrada">{!! $tx('inicio.hero.texto') !!}</p>
      <div class="cp-portada__acciones">
        <a class="cp-boton cp-boton--oro" href="{{ $whatsappOFormulario }}">@include('sitio::laboratorio.icono', ['i' => 'mensaje']){!! $tx('inicio.hero.boton_whatsapp') !!}</a>
        <a class="cp-boton cp-boton--contorno" href="#escuchanos">{!! $tx('inicio.hero.boton_solicitud') !!}</a>
      </div>
      <figure class="cp-cita cp-cita--chica">
        <blockquote>{!! $tx('inicio.hero.cita') !!}</blockquote>
        <figcaption>{!! $tx('inicio.hero.cita_firma') !!}</figcaption>
      </figure>
    </div>
  </div>
</section>
