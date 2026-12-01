{{-- PORTADA ELEGIDA · Plaza (A) con UN solo botón, «Contáctanos» (texto NUEVO).
     · En pantallas anchas (marco ≥ 700 px) abre la Conversación de la
       propuesta B como ventana de chat abajo a la derecha (popover nativo:
       Esc o un clic fuera la cierra). Sus respuestas llenan el formulario
       con el tema, llevan a #contacto o abren WhatsApp.
     · En el teléfono baja a #contacto (botones, ubicación) y, después, el
       formulario.
     Sin JS: es un enlace a #contacto. laboratorio.js §2 (data-cp-contactanos). --}}
@php($charla = 'cp-charla-'.\Illuminate\Support\Str::random(6))
<section class="cp-portada cp-portada--a cp-portada--elegida" data-cp-ancla="inicio">
  <div class="cp-picado" aria-hidden="true"></div>
  <div class="cp-envoltura cp-portada__rejilla">
    <div class="cp-portada__texto">
      <p class="cp-portada__lugar">@include('sitio::laboratorio.icono', ['i' => 'pin']){!! $tx('general.marca.lugar') !!}</p>
      <h1 class="cp-portada__titulo">{{ $titularInicio }} <span class="cp-subraya">{{ $titularFinal }}</span></h1>
      <p class="cp-portada__entrada">{!! $tx('inicio.hero.texto') !!}</p>
      <div class="cp-portada__acciones">
        <a class="cp-boton cp-boton--oro cp-boton--grande" href="#contacto" data-cp-contactanos="{{ $charla }}" aria-haspopup="dialog">@include('sitio::laboratorio.icono', ['i' => 'mensaje'])<span class="lab-nuevo">Contáctanos</span></a>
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

  {{-- La ventana de chat (solo pantallas anchas). --}}
  <div class="cp-charla cp-charla--flotante" id="{{ $charla }}" popover role="dialog" aria-label="{{ $tp('general.marca.nombre') }}">
    <div class="cp-charla__cabeza">
      <span class="cp-marca__sello">@include('sitio::laboratorio.icono', ['i' => 'casa'])</span>
      <span><b>{!! $tx('general.marca.nombre') !!}</b><small>{!! $tx('general.marca.lugar') !!}</small></span>
      <button type="button" class="cp-charla__cerrar" popovertarget="{{ $charla }}" popovertargetaction="hide" aria-label="Cerrar">@include('sitio::laboratorio.icono', ['i' => 'cerrar'])</button>
    </div>
    <div class="cp-charla__cuerpo">
      <p class="cp-globo cp-globo--cita">{!! $tx('inicio.hero.cita') !!}</p>
      <p class="cp-globo"><span class="lab-nuevo">¿En qué te podemos ayudar?</span></p>
      <div class="cp-charla__respuestas">
        <button type="button" class="cp-globo cp-globo--sale" data-lab-al-formulario data-tema="Orientación social"><span class="lab-nuevo">Necesito orientación</span></button>
        <button type="button" class="cp-globo cp-globo--sale" data-lab-al-formulario data-tema="Participación vecinal"><span class="lab-nuevo">Tengo una propuesta</span></button>
        <a class="cp-globo cp-globo--sale cp-globo--contorno" href="#escuchanos">{!! $tx('inicio.hero.boton_solicitud') !!}</a>
        <a class="cp-globo cp-globo--sale cp-globo--contorno" href="#contacto">{!! $tx('inicio.hero.boton_ubicacion') !!}</a>
      </div>
    </div>
    {{-- → WhatsApp (Datos de la Casa) o, sin número, #escuchanos --}}
    <a class="cp-boton cp-boton--oro cp-charla__pie" href="{{ $whatsappOFormulario }}">@include('sitio::laboratorio.icono', ['i' => 'mensaje']){!! $tx('inicio.hero.boton_whatsapp') !!}</a>
  </div>
</section>
