@extends('sitio::laboratorio-muestra-base')

{{--
    LA MUESTRA DE «NOTICIAS Y ACTIVIDADES» (/experimentar-diseno/muestra/noticias)
    El listado de /noticias con el nuevo diseño (report, «Details for …/muestra»,
    punto 5). Datos: SitioController::muestraNoticias() — los mismos que
    PublicacionController@index (filtro por tipo, 9 por página).

      · Cabecera guinda con papel picado, migas, titular y entrada (los textos
        de /noticias: noticias.listado.*).
      · El anuncio «Hoy» en todos los anchos.
      · Los tipos como fila de botones (en el teléfono se desliza de lado).
      · La primera de la página 1 destacada; las demás en tarjetas (renglones
        compactos en el teléfono).
      · Paginación con botones grandes.
--}}

@section('titulo', 'Muestra · '.$tp('noticias.listado.titulo'))
@section('nombre', 'Noticias y actividades')

@section('tira-extra')
  @if ($hoy->isEmpty() && ! $simularHoy)
    <a class="lab-tira__extra" href="{{ route('sitio.laboratorio.muestra.noticias', ['ver-hoy' => 1]) }}">Ver «Hoy» con noticias</a>
  @elseif ($simularHoy)
    <a class="lab-tira__extra" href="{{ route('sitio.laboratorio.muestra.noticias') }}">«Hoy» simulado · quitar</a>
  @endif
@endsection

@section('contenido')
  <header class="cp-cabecera" data-cp-ancla="arriba">
    <div class="cp-picado" aria-hidden="true"></div>
    <div class="cp-envoltura cp-cabecera__interior">
      {{-- → la portada (de muestra) --}}
      <p class="cp-migas"><a href="{{ $urlInicio }}">{{ $tp('noticias.listado.inicio') }}</a><span aria-hidden="true">/</span>{{ $tp('noticias.listado.titulo') }}</p>
      <h1 class="cp-cabecera__titulo">{!! $tx('noticias.listado.titulo') !!}</h1>
      <p class="cp-cabecera__entrada">{!! $tx('noticias.listado.entrada') !!}</p>
    </div>
  </header>

  <section class="cp-seccion cp-seccion--sec cp-listado">
    <div class="cp-envoltura">
      @include('sitio::laboratorio.hoy', ['siempre' => true])

      @if (count($tipos) > 1)
        <nav class="cp-filtros" aria-label="Filtrar por tipo">
          <div class="cp-filtros__pista">
            <a href="{{ route('sitio.laboratorio.muestra.noticias') }}" @if ($tipoActivo === '') aria-current="page" @endif>{{ $tp('noticias.listado.todas') }}</a>
            @foreach ($tipos as $clave => $nombre)
              <a href="{{ route('sitio.laboratorio.muestra.noticias', ['tipo' => $clave]) }}" @if ($tipoActivo === $clave) aria-current="page" @endif>{{ $nombre }}</a>
            @endforeach
          </div>
        </nav>
      @endif

      @if ($publicaciones->isEmpty())
        <p class="cp-vacio">@include('sitio::laboratorio.icono', ['i' => 'calendario']){!! $tx('noticias.listado.vacio') !!}</p>
      @else
        <ul class="cp-listado__rejilla">
          @foreach ($publicaciones as $noticia)
            <li @class(['cp-listado__destacada' => $loop->first && $publicaciones->onFirstPage()])>
              @include('sitio::laboratorio.noticia-tarjeta', ['destacada' => $loop->first && $publicaciones->onFirstPage()])
            </li>
          @endforeach
        </ul>
      @endif

      @if ($publicaciones->hasPages())
        <nav class="cp-paginas" aria-label="Páginas">
          @if (! $publicaciones->onFirstPage())
            <a class="cp-boton cp-boton--linea cp-boton--chico" href="{{ $publicaciones->previousPageUrl() }}" rel="prev">@include('sitio::laboratorio.icono', ['i' => 'izquierda'])Anteriores</a>
          @endif
          <span aria-current="page">Página {{ $publicaciones->currentPage() }} de {{ $publicaciones->lastPage() }}</span>
          @if ($publicaciones->hasMorePages())
            <a class="cp-boton cp-boton--linea cp-boton--chico" href="{{ $publicaciones->nextPageUrl() }}" rel="next"><span>Siguientes</span>@include('sitio::laboratorio.icono', ['i' => 'derecha'])</a>
          @endif
        </nav>
      @endif
    </div>
  </section>
@endsection
