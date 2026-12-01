@extends('sitio::layouts.app')

{{--
    /noticias/{slug} — la ficha de una noticia o actividad. Todo lo de aquí
    sale de su ficha del panel (Noticias y actividades): título, resumen,
    portada, fecha y lugar (si es actividad), el cuerpo con sus imágenes y
    botones, y los PDF. Controlador: PublicacionController@show (la
    publicación y tres más). Diseño nuevo (la ficha de muestra del laboratorio):

      · Cabecera guinda con papel picado: migas, tipo, titular y fecha.
      · Columna principal: la portada (se abre en grande en el visor), el
        resumen como entrada, el cuerpo y los PDF como botones.
      · Columna lateral (debajo, en el teléfono): «Cuándo» y «Dónde» con
        «Cómo llegar», «Compartir por WhatsApp» y «Comparte tu solicitud».
      · «Más noticias y actividades» en tarjetas.
--}}

@php
    $fechaPublicada = $publicacion->publicada_en?->locale('es')->translatedFormat('j \d\e F \d\e Y');
    // Compartir: el título y el enlace de esta ficha, en WhatsApp.
    $compartir = 'https://wa.me/?text='.rawurlencode($publicacion->titulo.' '.route('noticias.show', $publicacion->slug));
    $mapaDelLugar = \CasaDelPueblo\Sitio\View\DatosDelSitio::mapa($publicacion->lugar);
    $documentos = $publicacion->getMedia('documentos');
    $externo = 'target="_blank" rel="noopener noreferrer"';
@endphp

@section('titulo', $publicacion->tituloEnGoogle() !== '' ? $publicacion->tituloEnGoogle() : $publicacion->titulo)
@section('descripcion', $publicacion->resumen)
@if ($publicacion->portada() !== '')
  @section('imagen_social', $publicacion->portada())
@endif

@section('contenido')
  <article class="cp-ficha">
    <header class="cp-cabecera cp-cabecera--ficha">
      <div class="cp-picado" aria-hidden="true"></div>
      <div class="cp-envoltura cp-cabecera__interior">
        {{-- → la portada · → /noticias --}}
        <p class="cp-migas"><a href="{{ url('/') }}">{{ microsite_plain('noticias.listado.inicio', 'Inicio') }}</a><span aria-hidden="true">/</span><a href="{{ route('noticias.index') }}">{{ microsite_plain('noticias.listado.titulo', 'Noticias y actividades') }}</a></p>
        <p class="cp-etiqueta cp-etiqueta--sobre-guinda">{{ $publicacion->tipoLegible() }}</p>
        <h1 class="cp-cabecera__titulo">{{ $publicacion->titulo }}</h1>
        @if ($fechaPublicada)
          <p class="cp-cabecera__entrada">{{ $fechaPublicada }}</p>
        @endif
      </div>
    </header>

    <div class="cp-seccion cp-ficha__cuerpo">
      <div class="cp-envoltura cp-ficha__rejilla">
        <div class="cp-ficha__principal">
          @if ($publicacion->portada() !== '')
            {{-- La portada: se abre en grande en el visor del molde. --}}
            <button type="button" class="cp-ficha__portada" data-cp-abrir-visor
                    data-visor-img="{{ $publicacion->portada() }}" data-visor-alt="{{ $publicacion->titulo }}"
                    data-visor-titulo="{{ $publicacion->titulo }}"
                    aria-label="Ver la imagen en grande">
              <img src="{{ $publicacion->portada() }}" alt="{{ $publicacion->titulo }}" decoding="async">
            </button>
          @endif

          <p class="cp-ficha__entrada">{{ $publicacion->resumen }}</p>

          {{-- El cuerpo: el HTML del editor del panel, ya saneado (App\Contenido\CuerpoRico). --}}
          <div class="cp-prosa">{!! $publicacion->cuerpoHtml() !!}</div>

          @if ($documentos->isNotEmpty())
            <ul class="cp-documentos">
              @foreach ($documentos as $documento)
                {{-- → el PDF (otra pestaña) --}}
                <li><a class="cp-documento" href="{{ $documento->getUrl() }}" target="_blank" rel="noopener">@include('sitio::partials.icono', ['i' => 'periodico'])<span>{{ $documento->name }}</span><small>PDF</small></a></li>
              @endforeach
            </ul>
          @endif
        </div>

        <aside class="cp-ficha__lado">
          @if ($publicacion->esActividad() || filled($publicacion->lugar))
            <div class="cp-ficha__datos">
              <dl>
                @if ($publicacion->esActividad())
                  <div class="cp-dato">
                    <dt>@include('sitio::partials.icono', ['i' => 'calendario'])@msPlain('noticias.ficha.cuando', 'Cuándo', ['group' => 'Noticias y actividades · Ficha', 'label' => 'Rótulo de la fecha de una actividad'])</dt>
                    <dd>{{ $publicacion->fecha_actividad->locale('es')->translatedFormat('l j \d\e F \d\e Y, H:i') }} h</dd>
                  </div>
                @endif
                @if (filled($publicacion->lugar))
                  <div class="cp-dato">
                    <dt>@include('sitio::partials.icono', ['i' => 'pin'])@msPlain('noticias.ficha.donde', 'Dónde', ['group' => 'Noticias y actividades · Ficha', 'label' => 'Rótulo del lugar'])</dt>
                    <dd>{{ $publicacion->lugar }}</dd>
                  </div>
                @endif
              </dl>
              @if ($mapaDelLugar !== '')
                {{-- → Google Maps con el lugar (otra pestaña) --}}
                <a class="cp-boton cp-boton--linea cp-boton--chico" href="{{ $mapaDelLugar }}" {!! $externo !!}>@include('sitio::partials.icono', ['i' => 'mapa'])<span>@msPlain('noticias.ficha.como_llegar', 'Cómo llegar', ['group' => 'Noticias y actividades · Ficha', 'label' => 'Botón «Cómo llegar» (abre el lugar en Google Maps)'])</span></a>
              @endif
            </div>
          @endif
          {{-- → WhatsApp con el título y el enlace de esta ficha --}}
          <a class="cp-boton cp-boton--oro cp-boton--ancho" href="{{ $compartir }}" {!! $externo !!}>@include('sitio::partials.icono', ['i' => 'mensaje'])<span>@msPlain('noticias.ficha.compartir', 'Compartir por WhatsApp', ['group' => 'Noticias y actividades · Ficha', 'label' => 'Botón para compartir la noticia por WhatsApp'])</span></a>
          {{-- → #escuchanos (el formulario de la portada) --}}
          <a class="cp-boton cp-boton--linea cp-boton--ancho" href="{{ url('/') }}#escuchanos">@msPlain('noticias.ficha.boton', 'Comparte tu solicitud', ['group' => 'Noticias y actividades · Ficha', 'label' => 'Botón que lleva al formulario de la portada'])</a>
        </aside>
      </div>
    </div>

    @if ($relacionadas->isNotEmpty())
      <section class="cp-seccion cp-seccion--sec cp-ficha__mas">
        <div class="cp-envoltura">
          <div class="cp-noticias__cabeza">
            <h2 class="cp-titulo">@msPlain('noticias.ficha.mas', 'Más noticias y actividades', ['group' => 'Noticias y actividades · Ficha', 'label' => 'Titular de «más noticias» al final'])</h2>
            {{-- → /noticias --}}
            <a class="cp-enlace-flecha" href="{{ route('noticias.index') }}"><span>{{ microsite_plain('inicio.noticias.ver_todas', 'Ver todas las noticias y actividades') }}</span>@include('sitio::partials.icono', ['i' => 'flecha'])</a>
          </div>
          <ul class="cp-listado__rejilla">
            @foreach ($relacionadas as $noticia)
              <li>@include('sitio::partials.noticia-tarjeta', ['noticia' => $noticia])</li>
            @endforeach
          </ul>
        </div>
      </section>
    @endif
  </article>
@endsection
