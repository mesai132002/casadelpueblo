{{--
    UNA NOTICIA O ACTIVIDAD COMO TARJETA (/noticias y «Más noticias» de una
    ficha). En el teléfono es un renglón compacto (imagen pequeña a la
    izquierda, con la fecha encima); en pantallas anchas, una tarjeta con su
    imagen arriba. La destacada ocupa todo el ancho.
    → su ficha: /noticias/{slug} (route noticias.show).

    @param  \App\Models\Publicacion  $noticia
    @param  bool                     $destacada
--}}
@php($fecha = $fechaDe($noticia))
<a @class(['cp-tarjeta', 'cp-tarjeta--destacada' => $destacada ?? false]) href="{{ route('noticias.show', $noticia->slug) }}">
  <span class="cp-tarjeta__imagen">
    @if ($noticia->portada() !== '')
      <img src="{{ $noticia->portada() }}" alt="" loading="lazy" decoding="async">
    @else
      <span class="cp-hueco">@include('sitio::partials.icono', ['i' => 'periodico'])</span>
    @endif
    <span @class(['cp-fecha', 'cp-tarjeta__fecha', 'cp-fecha--noticia' => ! $noticia->esActividad()])><b>{{ $fecha?->format('j') }}</b><small>{{ $mesCorto($fecha) }}</small></span>
  </span>
  <span class="cp-tarjeta__texto">
    <span class="cp-etiqueta">{{ $noticia->tipoLegible() }}</span>
    <span class="cp-tarjeta__titulo">{{ $noticia->titulo }}</span>
    @if ($noticia->esActividad() || filled($noticia->lugar))
      <span class="cp-meta">
        @if ($noticia->esActividad())
          <span>@include('sitio::partials.icono', ['i' => 'reloj']){{ $noticia->fecha_actividad->locale('es')->translatedFormat('l j \d\e F · H:i') }}</span>
        @endif
        @if (filled($noticia->lugar))
          <span>@include('sitio::partials.icono', ['i' => 'pin']){{ $noticia->lugar }}</span>
        @endif
      </span>
    @endif
    <span class="cp-tarjeta__resumen">{{ $noticia->resumen }}</span>
  </span>
</a>
