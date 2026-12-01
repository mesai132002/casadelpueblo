{{-- PORTADA A · Plaza. Un botón principal (WhatsApp) y dos enlaces con
     flecha; la última palabra del titular subrayada en dorado; la tira de
     papel picado arriba y las palabras clave como franja al final.
     → WhatsApp o #escuchanos · #escuchanos · #contacto --}}
<section class="cp-portada cp-portada--a" data-cp-ancla="inicio">
  <div class="cp-picado" aria-hidden="true"></div>
  <div class="cp-envoltura cp-portada__rejilla">
    <div class="cp-portada__texto">
      <p class="cp-portada__lugar">@include('sitio::laboratorio.icono', ['i' => 'pin']){!! $tx('general.marca.lugar') !!}</p>
      <h1 class="cp-portada__titulo">{{ $titularInicio }} <span class="cp-subraya">{{ $titularFinal }}</span></h1>
      <p class="cp-portada__entrada">{!! $tx('inicio.hero.texto') !!}</p>
      <div class="cp-portada__acciones">
        <a class="cp-boton cp-boton--oro" href="{{ $whatsappOFormulario }}">@include('sitio::laboratorio.icono', ['i' => 'mensaje']){!! $tx('inicio.hero.boton_whatsapp') !!}</a>
        <a class="cp-enlace-flecha cp-enlace-flecha--claro" href="#escuchanos">{!! $tx('inicio.hero.boton_solicitud') !!}@include('sitio::laboratorio.icono', ['i' => 'flecha'])</a>
        <a class="cp-enlace-flecha cp-enlace-flecha--claro" href="#contacto">{!! $tx('inicio.hero.boton_ubicacion') !!}@include('sitio::laboratorio.icono', ['i' => 'flecha'])</a>
      </div>
    </div>
    <figure class="cp-cita">
      <blockquote>{!! $tx('inicio.hero.cita') !!}</blockquote>
      <figcaption>{!! $tx('inicio.hero.cita_firma') !!}</figcaption>
    </figure>
  </div>
  @if ($palabrasClave !== [])
    <ul class="cp-envoltura cp-portada__palabras">
      @foreach ($palabrasClave as $palabra)
        <li>{{ $palabra }}</li>
      @endforeach
    </ul>
  @endif
</section>
