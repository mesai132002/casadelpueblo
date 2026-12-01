{{-- PORTADA B · Conversación. A la izquierda el titular; a la derecha (en el
     teléfono, debajo) una ventana de chat: la Casa «dice» la cita y pregunta,
     y las respuestas llevan al formulario con el tema elegido
     (data-lab-al-formulario + data-tema, laboratorio.js) o a #contacto.
     La pregunta y dos respuestas son textos NUEVOS. --}}
<section class="cp-portada cp-portada--b" data-cp-ancla="inicio">
  <div class="cp-envoltura cp-portada__rejilla">
    <div class="cp-portada__texto">
      <p class="cp-portada__lugar">@include('sitio::laboratorio.icono', ['i' => 'pin']){!! $tx('general.marca.lugar') !!}</p>
      <h1 class="cp-portada__titulo">{!! $tx('inicio.hero.titulo') !!}</h1>
      <p class="cp-portada__entrada">{!! $tx('inicio.hero.texto') !!}</p>
      <p class="cp-portada__linea">{!! $tx('inicio.hero.palabras') !!}</p>
    </div>
    <div class="cp-charla" data-cp-aparece>
      <div class="cp-charla__cabeza">
        <span class="cp-marca__sello">@include('sitio::laboratorio.icono', ['i' => 'casa'])</span>
        <span><b>{!! $tx('general.marca.nombre') !!}</b><small>{!! $tx('general.marca.lugar') !!}</small></span>
      </div>
      <div class="cp-charla__cuerpo">
        <p class="cp-globo cp-globo--cita">{!! $tx('inicio.hero.cita') !!}</p>
        <p class="cp-globo"><span class="lab-nuevo">¿En qué te podemos ayudar?</span></p>
        <div class="cp-charla__respuestas">
          <button type="button" class="cp-globo cp-globo--sale" data-lab-al-formulario data-tema="Orientación social"><span class="lab-nuevo">Necesito orientación</span></button>
          <button type="button" class="cp-globo cp-globo--sale" data-lab-al-formulario data-tema="Participación vecinal"><span class="lab-nuevo">Tengo una propuesta</span></button>
          <a class="cp-globo cp-globo--sale cp-globo--contorno" href="#contacto">{!! $tx('inicio.hero.boton_ubicacion') !!}</a>
        </div>
      </div>
      <a class="cp-boton cp-boton--oro cp-charla__pie" href="{{ $whatsappOFormulario }}">@include('sitio::laboratorio.icono', ['i' => 'mensaje']){!! $tx('inicio.hero.boton_whatsapp') !!}</a>
    </div>
  </div>
</section>
