{{-- QUIÉNES SOMOS A · Editorial con sello. El primer párrafo como entrada
     grande; los otros dos en columnas; la transparencia en un recuadro
     dorado con escudo. El antetítulo es el rótulo del menú (mismo texto). --}}
<section class="cp-seccion cp-somos cp-somos--a" data-cp-ancla="quienes-somos">
  <div class="cp-envoltura cp-somos__rejilla">
    <div class="cp-somos__cabeza">
      <p class="cp-antetitulo">{!! $tx('general.menu.quienes') !!}</p>
      <h2 class="cp-titulo">{!! $tx('inicio.somos.titulo') !!}</h2>
    </div>
    <div class="cp-somos__cuerpo">
      <p class="cp-somos__destacado">{!! $tx('inicio.somos.parrafo1') !!}</p>
      <div class="cp-somos__columnas">
        <p>{!! $tx('inicio.somos.parrafo2') !!}</p>
        <p>{!! $tx('inicio.somos.parrafo3') !!}</p>
      </div>
      <aside class="cp-sello">
        @include('sitio::laboratorio.icono', ['i' => 'escudo'])
        <p>{!! $tx('inicio.somos.transparencia') !!}</p>
      </aside>
    </div>
  </div>
</section>
