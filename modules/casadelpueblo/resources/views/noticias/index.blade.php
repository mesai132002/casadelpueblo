@extends('sitio::layouts.app')

{{--
    /noticias — todas las noticias y actividades publicadas, las más nuevas
    primero, con filtro por tipo (los tipos: panel → Noticias y actividades →
    Tipos). Controlador: App\Http\Controllers\PublicacionController@index.
--}}

@section('titulo', microsite_plain('noticias.listado.titulo', 'Noticias y actividades'))

@section('contenido')
  <div class="cabecera-simple">
    <div class="wrap">
      {{-- → la portada --}}
      <p class="migas"><a href="{{ url('/') }}">@msPlain('noticias.listado.inicio', 'Inicio', ['group' => 'Noticias y actividades · Listado', 'label' => 'Migas · enlace a la portada'])</a> / @msPlain('noticias.listado.titulo', 'Noticias y actividades', ['group' => 'Noticias y actividades · Listado', 'label' => 'Titular (y título de la pestaña)'])</p>
      <h1 data-ms-field="noticias.listado.titulo">@msText('noticias.listado.titulo', 'Noticias y actividades', ['group' => 'Noticias y actividades · Listado', 'label' => 'Titular (y título de la pestaña)'])</h1>
      <p data-ms-field="noticias.listado.entrada">@msText('noticias.listado.entrada', 'Encuentros comunitarios, jornadas informativas, reuniones vecinales y seguimiento de gestiones.', ['group' => 'Noticias y actividades · Listado', 'label' => 'Entrada'])</p>
    </div>
  </div>

  <section>
    <div class="wrap">
      @if (count($tipos) > 1)
        <ul class="filtros" aria-label="Filtrar por tipo">
          <li><a href="{{ route('noticias.index') }}" @if ($tipoActivo === '') aria-current="page" @endif>@msPlain('noticias.listado.todas', 'Todas', ['group' => 'Noticias y actividades · Listado', 'label' => 'Filtro «Todas»'])</a></li>
          @foreach ($tipos as $clave => $nombre)
            <li><a href="{{ route('noticias.index', ['tipo' => $clave]) }}" @if ($tipoActivo === $clave) aria-current="page" @endif>{{ $nombre }}</a></li>
          @endforeach
        </ul>
      @endif

      <ul class="news">
        @forelse ($publicaciones as $noticia)
          @include('sitio::partials.noticia-item', ['noticia' => $noticia])
        @empty
          <li data-ms-field="noticias.listado.vacio">@msText('noticias.listado.vacio', 'Todavía no hay noticias ni actividades publicadas en esta sección.', ['group' => 'Noticias y actividades · Listado', 'label' => 'Aviso cuando no hay ninguna'])</li>
        @endforelse
      </ul>

      @if ($publicaciones->hasPages())
        <nav class="paginas" aria-label="Páginas">
          @if (! $publicaciones->onFirstPage())
            <a href="{{ $publicaciones->previousPageUrl() }}" rel="prev">← Anteriores</a>
          @endif
          <span aria-current="page">Página {{ $publicaciones->currentPage() }} de {{ $publicaciones->lastPage() }}</span>
          @if ($publicaciones->hasMorePages())
            <a href="{{ $publicaciones->nextPageUrl() }}" rel="next">Siguientes →</a>
          @endif
        </nav>
      @endif
    </div>
  </section>
@endsection
