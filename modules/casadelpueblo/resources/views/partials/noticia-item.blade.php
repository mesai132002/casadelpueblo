{{--
    UNA NOTICIA O ACTIVIDAD en la lista (portada #noticias y /noticias), con la
    forma de la lista del boceto: el título en negritas y debajo su texto.
    Lleva a su ficha: /noticias/{slug} (route noticias.show).

    @param  \App\Models\Publicacion  $noticia
--}}
<li>
  <a href="{{ route('noticias.show', $noticia->slug) }}">
    <span class="news__tipo">{{ $noticia->tipoLegible() }}</span>
    <b>{{ $noticia->titulo }}</b>
    @if ($noticia->esActividad() || filled($noticia->lugar))
      <span class="news__meta">
        @if ($noticia->esActividad())
          {{ $noticia->fecha_actividad->locale('es')->translatedFormat('l j \d\e F \d\e Y · H:i') }}
        @endif
        @if (filled($noticia->lugar))
          {{ $noticia->esActividad() ? '·' : '' }} {{ $noticia->lugar }}
        @endif
      </span>
    @endif
    <span class="news__resumen">{{ $noticia->resumen }}</span>
  </a>
</li>
