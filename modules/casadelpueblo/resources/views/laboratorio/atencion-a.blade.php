{{-- ATENCIÓN A · Mosaico con íconos. Seis tarjetas con ícono (por posición:
     $tarjetas en laboratorio.blade.php) y número; dos columnas en el
     teléfono, tres en pantallas anchas. No son botones: no llevan efecto
     al pasar el ratón. --}}
<section class="cp-seccion cp-seccion--sec cp-atencion cp-atencion--a" data-cp-ancla="atencion-ciudadana">
  <div class="cp-envoltura">
    <p class="cp-antetitulo">{!! $tx('general.menu.atencion') !!}</p>
    <h2 class="cp-titulo">{!! $tx('inicio.atencion.titulo') !!}</h2>
    <p class="cp-entrada">{!! $tx('inicio.atencion.entrada') !!}</p>
    <ul class="cp-atencion__rejilla">
      @foreach ($tarjetas as $tarjeta)
        <li class="cp-servicio">
          <span class="cp-servicio__icono">@include('sitio::laboratorio.icono', ['i' => $tarjeta['icono']])</span>
          <span class="cp-servicio__num" aria-hidden="true">{{ sprintf('%02d', $tarjeta['n']) }}</span>
          <h3>{!! $tarjeta['titulo'] !!}</h3>
          <p>{!! $tarjeta['texto'] !!}</p>
        </li>
      @endforeach
    </ul>
    <p class="cp-nota">@include('sitio::laboratorio.icono', ['i' => 'info'])<span>{!! $tx('inicio.atencion.nota') !!}</span></p>
  </div>
</section>
