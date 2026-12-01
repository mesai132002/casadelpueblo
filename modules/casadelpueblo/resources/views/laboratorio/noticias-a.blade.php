{{-- NOTICIAS A · Destacada y lista. La más reciente en grande con su imagen
     de portada (panel → Noticias y actividades → Portada); las demás en
     renglones con la fecha como hoja de calendario. Cada una → su ficha ($urlNoticia: /noticias/{slug}, o la de la muestra).
     Sin noticias: el aviso de «vacío» de la portada.

     CON 'conHoy' => true (la elegida): en el TELÉFONO la lista de las demás
     se quita y, en su lugar, el anuncio «Hoy» (laboratorio/hoy) con SOLO las
     noticias y actividades de hoy. Si hay algo hoy, la destacada
     también se quita en el teléfono (sería la misma noticia); sin nada hoy,
     queda como respaldo. En pantallas anchas, igual que
     la A. «Hoy» y su aviso de vacío son textos NUEVOS. --}}
@php($conHoy = $conHoy ?? false)
<section @class(['cp-seccion', 'cp-seccion--sec', 'cp-noticias', 'cp-noticias--a', 'cp-noticias--con-hoy' => $conHoy, 'cp-noticias--hay-hoy' => $conHoy && $hoy->isNotEmpty()]) data-cp-ancla="noticias">
  <div class="cp-envoltura">
    <div class="cp-noticias__cabeza">
      <div>
        <p class="cp-antetitulo">{!! $tx('general.menu.noticias') !!}</p>
        <h2 class="cp-titulo">{!! $tx('inicio.noticias.titulo') !!}</h2>
        <p class="cp-entrada">{!! $tx('inicio.noticias.entrada') !!}</p>
      </div>
      @if ($noticias->isNotEmpty())
        {{-- → /noticias --}}
        <a class="cp-enlace-flecha" href="{{ $urlNoticias }}">{{ rtrim($tp('inicio.noticias.ver_todas'), ' →') }}@include('sitio::laboratorio.icono', ['i' => 'flecha'])</a>
      @endif
    </div>

    @if ($conHoy)
      @include('sitio::laboratorio.hoy')
    @endif

    @if ($noticias->isEmpty())
      <p class="cp-vacio">@include('sitio::laboratorio.icono', ['i' => 'calendario']){!! $tx('inicio.noticias.vacio') !!}</p>
    @else
      @php($primera = $noticias->first())
      <div class="cp-noticias__rejilla">
        <a class="cp-destacada" href="{{ $urlNoticia($primera) }}">
          <span class="cp-destacada__imagen">
            @if ($primera->portada() !== '')
              <img src="{{ $primera->portada() }}" alt="" loading="lazy" decoding="async">
            @else
              <span class="cp-hueco">@include('sitio::laboratorio.icono', ['i' => 'periodico'])</span>
            @endif
          </span>
          <span class="cp-destacada__texto">
            <span class="cp-etiqueta">{{ $primera->tipoLegible() }}</span>
            <span class="cp-destacada__titulo">{{ $primera->titulo }}</span>
            @if ($primera->esActividad() || filled($primera->lugar))
              <span class="cp-meta">
                @if ($primera->esActividad())
                  <span>@include('sitio::laboratorio.icono', ['i' => 'calendario']){{ $primera->fecha_actividad->locale('es')->translatedFormat('l j \d\e F · H:i') }}</span>
                @endif
                @if (filled($primera->lugar))
                  <span>@include('sitio::laboratorio.icono', ['i' => 'pin']){{ $primera->lugar }}</span>
                @endif
              </span>
            @endif
            <span class="cp-resumen">{{ $primera->resumen }}</span>
          </span>
        </a>

        @if ($noticias->count() > 1)
          <ul class="cp-noticias__lista">
            @foreach ($noticias->slice(1) as $noticia)
              @php($fecha = $fechaDe($noticia))
              <li>
                <a class="cp-fila-noticia" href="{{ $urlNoticia($noticia) }}">
                  <span @class(['cp-fecha', 'cp-fecha--noticia' => ! $noticia->esActividad()])>
                    <b>{{ $fecha?->format('j') }}</b><small>{{ $mesCorto($fecha) }}</small>
                  </span>
                  <span class="cp-fila-noticia__texto">
                    <span class="cp-etiqueta">{{ $noticia->tipoLegible() }}</span>
                    <span class="cp-fila-noticia__titulo">{{ $noticia->titulo }}</span>
                    @if (filled($noticia->lugar))
                      <span class="cp-meta"><span>@include('sitio::laboratorio.icono', ['i' => 'pin']){{ $noticia->lugar }}</span></span>
                    @endif
                  </span>
                </a>
              </li>
            @endforeach
          </ul>
        @endif
      </div>
    @endif
  </div>
</section>
