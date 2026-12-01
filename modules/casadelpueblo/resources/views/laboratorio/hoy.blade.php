{{-- EL ANUNCIO «HOY»: solo las noticias y actividades de hoy ($hoy,
     SitioController::paginaDeTrabajo), que pasan solas cada 6 s
     (data-cp-cada, laboratorio.js) y se detienen un momento al tocarlas.
     Cada una → su ficha ($urlNoticia). «Hoy» y su aviso de vacío son textos
     NUEVOS.

     @param  bool  $siempre  true = en todos los anchos (la página de
                             noticias); si no, solo en el teléfono (portada). --}}
<div @class(['cp-hoy', 'cp-hoy--siempre' => $siempre ?? false]) data-cp-hoy data-cp-cada="6000">
  <p class="cp-hoy__cabeza"><span class="cp-hoy__luz" aria-hidden="true"></span><b class="lab-nuevo">Hoy</b><span>{{ today()->locale('es')->translatedFormat('l j \d\e F') }}</span></p>
  @if ($hoy->isEmpty())
    <p class="cp-hoy__vacio"><span class="lab-nuevo">Hoy no hay actividades programadas.</span></p>
  @else
    <ol class="cp-hoy__lista" aria-live="polite">
      @foreach ($hoy as $deHoy)
        <li data-cp-hoy-item @if (! $loop->first) hidden @endif>
          <a class="cp-hoy__enlace" href="{{ $urlNoticia($deHoy) }}">
            <span class="cp-hoy__hora">{{ $deHoy->esActividad() ? $deHoy->fecha_actividad->format('H:i') : $deHoy->tipoLegible() }}</span>
            <span class="cp-hoy__titulo">{{ $deHoy->titulo }}</span>
            @if (filled($deHoy->lugar))
              <span class="cp-hoy__lugar">@include('sitio::laboratorio.icono', ['i' => 'pin']){{ $deHoy->lugar }}</span>
            @endif
          </a>
        </li>
      @endforeach
    </ol>
    @if ($hoy->count() > 1)
      <div class="cp-hoy__puntos">
        @foreach ($hoy as $deHoy)
          <button type="button" data-cp-hoy-ir="{{ $loop->index }}" aria-label="Ver {{ $loop->iteration }} de {{ $loop->count }}" @if ($loop->first) aria-current="true" @endif></button>
        @endforeach
      </div>
    @endif
  @endif
</div>
