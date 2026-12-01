{{-- ATENCIÓN B · Lista que se abre. <details> nativos (sin JS); dentro, la
     explicación y «Pedir orientación sobre esto» (texto NUEVO) → el
     formulario con ese tema ya elegido (data-lab-al-formulario). --}}
<section class="cp-seccion cp-seccion--sec cp-atencion cp-atencion--b" data-cp-ancla="atencion-ciudadana">
  <div class="cp-envoltura">
    <p class="cp-antetitulo">{!! $tx('general.menu.atencion') !!}</p>
    <h2 class="cp-titulo">{!! $tx('inicio.atencion.titulo') !!}</h2>
    <p class="cp-entrada">{!! $tx('inicio.atencion.entrada') !!}</p>
    <div class="cp-lista-abre">
      @foreach ($tarjetas as $tarjeta)
        <details class="cp-abre" @if ($loop->first) open @endif>
          <summary>
            <span class="cp-servicio__icono">@include('sitio::laboratorio.icono', ['i' => $tarjeta['icono']])</span>
            <span class="cp-abre__titulo">{!! $tarjeta['titulo'] !!}</span>
            <span class="cp-abre__flecha">@include('sitio::laboratorio.icono', ['i' => 'abajo'])</span>
          </summary>
          <div class="cp-abre__cuerpo">
            <p>{!! $tarjeta['texto'] !!}</p>
            <button type="button" class="cp-boton cp-boton--linea cp-boton--chico" data-lab-al-formulario data-tema="{{ $tarjeta['tema'] }}"><span class="lab-nuevo">Pedir orientación sobre esto</span>@include('sitio::laboratorio.icono', ['i' => 'flecha'])</button>
          </div>
        </details>
      @endforeach
    </div>
    <p class="cp-nota">@include('sitio::laboratorio.icono', ['i' => 'info'])<span>{!! $tx('inicio.atencion.nota') !!}</span></p>
  </div>
</section>
