@extends('sitio::layouts.app')

{{--
    /noticias — todas las noticias y actividades publicadas, las más nuevas
    primero, con filtro por tipo (los tipos: panel → Noticias y actividades →
    Tipos). Controlador: App\Http\Controllers\PublicacionController@index
    (9 por página). Diseño nuevo (la muestra de noticias del laboratorio):

      · Cabecera guinda con papel picado, migas, titular y entrada.
      · El anuncio «Hoy» en todos los anchos (partials/hoy).
      · Los tipos como fila de botones (en el teléfono se desliza de lado).
      · La primera de la página 1, destacada; las demás en tarjetas
        (partials/noticia-tarjeta: renglones compactos en el teléfono; 2
        columnas en tableta, 3 en la computadora).
      · Paginación con botones.
--}}

@section('titulo', microsite_plain('noticias.listado.titulo', 'Noticias y actividades'))

@section('contenido')
  <header class="cp-cabecera">
    <div class="cp-picado" aria-hidden="true"></div>
    <div class="cp-envoltura cp-cabecera__interior">
      {{-- → la portada --}}
      <p class="cp-migas"><a href="{{ url('/') }}">@msPlain('noticias.listado.inicio', 'Inicio', ['group' => 'Noticias y actividades · Listado', 'label' => 'Migas · enlace a la portada'])</a><span aria-hidden="true">/</span>@msPlain('noticias.listado.titulo', 'Noticias y actividades', ['group' => 'Noticias y actividades · Listado', 'label' => 'Titular (y título de la pestaña)'])</p>
      <h1 class="cp-cabecera__titulo" data-ms-field="noticias.listado.titulo">@msText('noticias.listado.titulo', 'Noticias y actividades', ['group' => 'Noticias y actividades · Listado', 'label' => 'Titular (y título de la pestaña)'])</h1>
      <p class="cp-cabecera__entrada" data-ms-field="noticias.listado.entrada">@msText('noticias.listado.entrada', 'Encuentros comunitarios, jornadas informativas, reuniones vecinales y seguimiento de gestiones.', ['group' => 'Noticias y actividades · Listado', 'label' => 'Entrada'])</p>
    </div>
  </header>

  <section class="cp-seccion cp-seccion--sec cp-listado">
    <div class="cp-envoltura">
      @include('sitio::partials.hoy', ['siempre' => true])

      @if (count($tipos) > 1)
        <nav class="cp-filtros" aria-label="Filtrar por tipo">
          <div class="cp-filtros__pista">
            {{-- → /noticias · /noticias?tipo=… --}}
            <a href="{{ route('noticias.index') }}" @if ($tipoActivo === '') aria-current="page" @endif>@msPlain('noticias.listado.todas', 'Todas', ['group' => 'Noticias y actividades · Listado', 'label' => 'Filtro «Todas»'])</a>
            @foreach ($tipos as $clave => $nombre)
              <a href="{{ route('noticias.index', ['tipo' => $clave]) }}" @if ($tipoActivo === $clave) aria-current="page" @endif>{{ $nombre }}</a>
            @endforeach
          </div>
        </nav>
      @endif

      @if ($publicaciones->isEmpty())
        <p class="cp-vacio">@include('sitio::partials.icono', ['i' => 'calendario'])<span data-ms-field="noticias.listado.vacio">@msText('noticias.listado.vacio', 'Todavía no hay noticias ni actividades publicadas en esta sección.', ['group' => 'Noticias y actividades · Listado', 'label' => 'Aviso cuando no hay ninguna'])</span></p>
      @else
        <ul class="cp-listado__rejilla">
          @foreach ($publicaciones as $noticia)
            @php($destacada = $loop->first && $publicaciones->onFirstPage())
            <li @class(['cp-listado__destacada' => $destacada])>
              @include('sitio::partials.noticia-tarjeta', ['noticia' => $noticia, 'destacada' => $destacada])
            </li>
          @endforeach
        </ul>
      @endif

      @if ($publicaciones->hasPages())
        <nav class="cp-paginas" aria-label="Páginas">
          @if (! $publicaciones->onFirstPage())
            <a class="cp-boton cp-boton--linea cp-boton--chico" href="{{ $publicaciones->previousPageUrl() }}" rel="prev">@include('sitio::partials.icono', ['i' => 'izquierda'])Anteriores</a>
          @endif
          <span aria-current="page">Página {{ $publicaciones->currentPage() }} de {{ $publicaciones->lastPage() }}</span>
          @if ($publicaciones->hasMorePages())
            <a class="cp-boton cp-boton--linea cp-boton--chico" href="{{ $publicaciones->nextPageUrl() }}" rel="next"><span>Siguientes</span>@include('sitio::partials.icono', ['i' => 'derecha'])</a>
          @endif
        </nav>
      @endif
    </div>
  </section>
@endsection
