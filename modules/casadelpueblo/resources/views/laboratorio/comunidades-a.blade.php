{{-- GESTIÓN COMUNITARIA A · Letrero. Las localidades (Datos de la Casa)
     en grande y numeradas; la cabecera en guinda. Tocar una → el formulario
     con la localidad escrita (data-lab-al-formulario + data-localidad). --}}
<section class="cp-seccion cp-comunidades cp-comunidades--a" data-cp-ancla="gestion-comunitaria">
  <div class="cp-envoltura">
    <p class="cp-antetitulo">{!! $tx('general.menu.gestion') !!}</p>
    <h2 class="cp-titulo">{!! $tx('inicio.gestion.titulo') !!}</h2>
    <p class="cp-entrada">{!! $tx('inicio.gestion.texto') !!}</p>
    <p class="cp-ayuda">@include('sitio::laboratorio.icono', ['i' => 'pin'])<span class="lab-nuevo">Toca tu comunidad para escribirnos desde ahí.</span></p>
    <ol class="cp-letrero" aria-label="{{ $tp('inicio.gestion.localidades_etiqueta') }}">
      @foreach ($localidades as $localidad)
        <li>
          <button type="button" @class(['cp-letrero__fila', 'cp-letrero__fila--cabecera' => str_contains(mb_strtolower($localidad), 'cabecera')]) data-lab-al-formulario data-localidad="{{ $localidad }}">
            <span class="cp-letrero__num" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span>
            <span class="cp-letrero__nombre">{{ $localidad }}</span>
            @include('sitio::laboratorio.icono', ['i' => 'flecha'])
          </button>
        </li>
      @endforeach
    </ol>
    <p class="cp-nota">@include('sitio::laboratorio.icono', ['i' => 'info'])<span>{!! $tx('inicio.gestion.nota') !!}</span></p>
  </div>
</section>
