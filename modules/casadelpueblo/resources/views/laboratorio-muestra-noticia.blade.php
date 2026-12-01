@extends('sitio::laboratorio-muestra-base')

{{--
    LA MUESTRA DE UNA NOTICIA (/experimentar-diseno/muestra/noticias/{slug})
    La ficha de /noticias/{slug} con el nuevo diseño. Datos:
    SitioController::muestraNoticia() — los mismos que PublicacionController@show
    (la publicación y tres más).

      · Cabecera guinda con papel picado: migas, tipo, titular y fecha.
      · Columna principal: la portada (se abre en grande en el visor), el
        resumen como entrada, el cuerpo y los PDF como botones.
      · Columna lateral (debajo, en el teléfono): «Cuándo» y «Dónde» con
        «Cómo llegar», «Compartir por WhatsApp» y «Comparte tu solicitud».
      · «Más noticias y actividades» en tarjetas.
    «Compartir por WhatsApp» y «Cómo llegar» son textos NUEVOS.
--}}

@php
    $fechaPublicada = $publicacion->publicada_en?->locale('es')->translatedFormat('j \d\e F \d\e Y');
    // Compartir: el enlace de la ficha DE VERDAD (no el de la muestra).
    $compartir = 'https://wa.me/?text='.rawurlencode($publicacion->titulo.' '.route('noticias.show', $publicacion->slug));
    $mapaDelLugar = filled($publicacion->lugar)
        ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($publicacion->lugar.', Paso de Ovejas, Veracruz')
        : '';
    $documentos = $publicacion->getMedia('documentos');
@endphp

@section('titulo', 'Muestra · '.$publicacion->titulo)
@section('nombre', 'Una noticia')

@section('contenido')
  <article class="cp-ficha">
    <header class="cp-cabecera cp-cabecera--ficha" data-cp-ancla="arriba">
      <div class="cp-picado" aria-hidden="true"></div>
      <div class="cp-envoltura cp-cabecera__interior">
        {{-- → la portada · → el listado (de muestra) --}}
        <p class="cp-migas"><a href="{{ $urlInicio }}">{{ $tp('noticias.listado.inicio') }}</a><span aria-hidden="true">/</span><a href="{{ $urlNoticias }}">{{ $tp('noticias.listado.titulo') }}</a></p>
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
            <button type="button" class="cp-ficha__portada" data-cp-abrir-visor
                    data-visor-img="{{ $publicacion->portada() }}" data-visor-alt="{{ $publicacion->titulo }}"
                    data-visor-titulo="{{ $publicacion->titulo }}" data-visor-descripcion="" data-visor-destino="" data-visor-rotulo=""
                    aria-label="Ver la imagen en grande">
              <img src="{{ $publicacion->portada() }}" alt="{{ $publicacion->titulo }}" decoding="async">
            </button>
          @endif

          <p class="cp-ficha__entrada">{{ $publicacion->resumen }}</p>

          <div class="cp-prosa">{!! $publicacion->cuerpoHtml() !!}</div>

          @if ($documentos->isNotEmpty())
            <ul class="cp-documentos">
              @foreach ($documentos as $documento)
                <li><a class="cp-documento" href="{{ $documento->getUrl() }}">@include('sitio::laboratorio.icono', ['i' => 'periodico'])<span>{{ $documento->name }}</span><small>PDF</small></a></li>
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
                    <dt>@include('sitio::laboratorio.icono', ['i' => 'calendario'])Cuándo</dt>
                    <dd>{{ $publicacion->fecha_actividad->locale('es')->translatedFormat('l j \d\e F \d\e Y, H:i') }} h</dd>
                  </div>
                @endif
                @if (filled($publicacion->lugar))
                  <div class="cp-dato">
                    <dt>@include('sitio::laboratorio.icono', ['i' => 'pin'])Dónde</dt>
                    <dd>{{ $publicacion->lugar }}</dd>
                  </div>
                @endif
              </dl>
              @if ($mapaDelLugar !== '')
                <a class="cp-boton cp-boton--linea cp-boton--chico" href="{{ $mapaDelLugar }}">@include('sitio::laboratorio.icono', ['i' => 'mapa'])<span class="lab-nuevo">Cómo llegar</span></a>
              @endif
            </div>
          @endif
          {{-- → WhatsApp con el título y el enlace de la ficha --}}
          <a class="cp-boton cp-boton--oro cp-boton--ancho" href="{{ $compartir }}">@include('sitio::laboratorio.icono', ['i' => 'mensaje'])<span class="lab-nuevo">Compartir por WhatsApp</span></a>
          {{-- → el formulario de la portada (de muestra) --}}
          <a class="cp-boton cp-boton--linea cp-boton--ancho" href="{{ $urlInicio }}#escuchanos">{{ $tp('noticias.ficha.boton') }}</a>
        </aside>
      </div>
    </div>

    @if ($relacionadas->isNotEmpty())
      <section class="cp-seccion cp-seccion--sec cp-ficha__mas">
        <div class="cp-envoltura">
          <div class="cp-noticias__cabeza">
            <h2 class="cp-titulo">{{ $tp('noticias.ficha.mas') }}</h2>
            <a class="cp-enlace-flecha" href="{{ $urlNoticias }}">{{ rtrim($tp('inicio.noticias.ver_todas'), ' →') }}@include('sitio::laboratorio.icono', ['i' => 'flecha'])</a>
          </div>
          <ul class="cp-listado__rejilla">
            @foreach ($relacionadas as $noticia)
              <li>@include('sitio::laboratorio.noticia-tarjeta')</li>
            @endforeach
          </ul>
        </div>
      </section>
    @endif
  </article>
@endsection
