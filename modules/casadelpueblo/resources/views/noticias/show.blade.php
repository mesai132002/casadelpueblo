@extends('sitio::layouts.app')

{{--
    /noticias/{slug} — la ficha de una noticia o actividad. Todo lo de aquí
    sale de su ficha del panel (Noticias y actividades): título, resumen,
    portada, fecha y lugar (si es actividad), el cuerpo con sus imágenes y
    botones, y los PDF. Controlador: PublicacionController@show.
--}}

@section('titulo', $publicacion->tituloEnGoogle() !== '' ? $publicacion->tituloEnGoogle() : $publicacion->titulo)
@section('descripcion', $publicacion->resumen)
@if ($publicacion->portada() !== '')
  @section('imagen_social', $publicacion->portada())
@endif

@section('contenido')
  <div class="cabecera-simple">
    <div class="wrap">
      {{-- → la portada · → /noticias --}}
      <p class="migas"><a href="{{ url('/') }}">Inicio</a> / <a href="{{ route('noticias.index') }}">@msPlain('noticias.listado.titulo', 'Noticias y actividades', ['group' => 'Noticias y actividades · Listado', 'label' => 'Titular (y título de la pestaña)'])</a></p>
      <h1>{{ $publicacion->titulo }}</h1>
      <p>{{ $publicacion->tipoLegible() }}@if ($publicacion->publicada_en) · {{ $publicacion->publicada_en->locale('es')->translatedFormat('j \d\e F \d\e Y') }}@endif</p>
    </div>
  </div>

  <section>
    <div class="wrap ficha">
      @if ($publicacion->portada() !== '')
        <button type="button" class="fig__lupa" data-zoom="{{ $publicacion->portada() }}" data-zoom-alt="{{ $publicacion->titulo }}" aria-label="Ver la imagen en grande">
          <img class="ficha__portada" src="{{ $publicacion->portada() }}" alt="{{ $publicacion->titulo }}">
        </button>
      @endif

      @if ($publicacion->esActividad() || filled($publicacion->lugar))
        <p class="ficha__datos">
          @if ($publicacion->esActividad())
            <span><strong>Cuándo:</strong> {{ $publicacion->fecha_actividad->locale('es')->translatedFormat('l j \d\e F \d\e Y, H:i') }} h</span>
          @endif
          @if (filled($publicacion->lugar))
            <span><strong>Dónde:</strong> {{ $publicacion->lugar }}</span>
          @endif
        </p>
      @endif

      <p class="lead">{{ $publicacion->resumen }}</p>

      <div class="prosa">{!! $publicacion->cuerpoHtml() !!}</div>

      @php($documentos = $publicacion->getMedia('documentos'))
      @if ($documentos->isNotEmpty())
        <ul class="documentos">
          @foreach ($documentos as $documento)
            <li><a href="{{ $documento->getUrl() }}" target="_blank" rel="noopener">{{ $documento->name }} (PDF)</a></li>
          @endforeach
        </ul>
      @endif

      @if ($relacionadas->isNotEmpty())
        <h2 class="mas">@msPlain('noticias.ficha.mas', 'Más noticias y actividades', ['group' => 'Noticias y actividades · Ficha', 'label' => 'Titular de «más noticias» al final'])</h2>
        <ul class="news">
          @foreach ($relacionadas as $noticia)
            @include('sitio::partials.noticia-item', ['noticia' => $noticia])
          @endforeach
        </ul>
      @endif

      {{-- → #escuchanos (el formulario de la portada) --}}
      <p class="mas"><a class="btn p" href="{{ url('/') }}#escuchanos">@msPlain('noticias.ficha.boton', 'Comparte tu solicitud', ['group' => 'Noticias y actividades · Ficha', 'label' => 'Botón al final de cada ficha (lleva al formulario)'])</a></p>
    </div>
  </section>
@endsection
