{{-- QUIÉNES SOMOS B · Carta. Los párrafos como una carta de la Casa, con su
     timbre y firmada con la firma de la cita de la portada
     (inicio.hero.cita_firma). La transparencia, como posdata. --}}
<section class="cp-seccion cp-seccion--sec cp-somos cp-somos--b" data-cp-ancla="quienes-somos">
  <div class="cp-envoltura">
    <article class="cp-carta">
      <span class="cp-carta__timbre" aria-hidden="true">@include('sitio::laboratorio.icono', ['i' => 'casa'])</span>
      <p class="cp-antetitulo">{!! $tx('general.menu.quienes') !!}</p>
      <h2 class="cp-titulo">{!! $tx('inicio.somos.titulo') !!}</h2>
      <div class="cp-carta__texto">
        <p>{!! $tx('inicio.somos.parrafo1') !!}</p>
        <p>{!! $tx('inicio.somos.parrafo2') !!}</p>
        <p>{!! $tx('inicio.somos.parrafo3') !!}</p>
      </div>
      <p class="cp-carta__firma">{!! $tx('inicio.hero.cita_firma') !!}</p>
      <p class="cp-carta__posdata">@include('sitio::laboratorio.icono', ['i' => 'info'])<span>{!! $tx('inicio.somos.transparencia') !!}</span></p>
    </article>
  </div>
</section>
