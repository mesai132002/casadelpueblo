{{-- NOTICIAS B · Agenda. Línea de tiempo: la fecha a la izquierda (la de la
     actividad o, en una noticia, la de publicación) y la ficha a la derecha.
     Actividad = fecha en guinda lleno; noticia = en contorno.
     Cada una → /noticias/{slug}. --}}
<section class="cp-seccion cp-seccion--sec cp-noticias cp-noticias--b" data-cp-ancla="noticias">
  <div class="cp-envoltura">
    <div class="cp-noticias__cabeza">
      <div>
        <p class="cp-antetitulo">{!! $tx('general.menu.noticias') !!}</p>
        <h2 class="cp-titulo">{!! $tx('inicio.noticias.titulo') !!}</h2>
        <p class="cp-entrada">{!! $tx('inicio.noticias.entrada') !!}</p>
      </div>
    </div>

    @if ($noticias->isEmpty())
      <p class="cp-vacio">@include('sitio::laboratorio.icono', ['i' => 'calendario']){!! $tx('inicio.noticias.vacio') !!}</p>
    @else
      <ol class="cp-agenda">
        @foreach ($noticias as $noticia)
          @php($fecha = $fechaDe($noticia))
          <li @class(['cp-agenda__item', 'cp-agenda__item--actividad' => $noticia->esActividad()])>
            <span class="cp-agenda__fecha">
              <b>{{ $fecha?->format('j') }}</b>
              <small>{{ $mesCorto($fecha) }}</small>
            </span>
            <a class="cp-agenda__tarjeta" href="{{ route('noticias.show', $noticia->slug) }}">
              <span class="cp-etiqueta">{{ $noticia->tipoLegible() }}</span>
              <span class="cp-agenda__titulo">{{ $noticia->titulo }}</span>
              @if ($noticia->esActividad() || filled($noticia->lugar))
                <span class="cp-meta">
                  @if ($noticia->esActividad())
                    <span>@include('sitio::laboratorio.icono', ['i' => 'reloj']){{ $noticia->fecha_actividad->format('H:i') }}</span>
                  @endif
                  @if (filled($noticia->lugar))
                    <span>@include('sitio::laboratorio.icono', ['i' => 'pin']){{ $noticia->lugar }}</span>
                  @endif
                </span>
              @endif
              <span class="cp-resumen">{{ $noticia->resumen }}</span>
            </a>
          </li>
        @endforeach
      </ol>
      {{-- → /noticias --}}
      <p class="cp-noticias__todas"><a class="cp-enlace-flecha" href="{{ route('noticias.index') }}">{{ rtrim($tp('inicio.noticias.ver_todas'), ' →') }}@include('sitio::laboratorio.icono', ['i' => 'flecha'])</a></p>
    @endif
  </div>
</section>
