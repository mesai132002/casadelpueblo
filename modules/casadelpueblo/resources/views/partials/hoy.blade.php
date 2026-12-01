{{--
    EL ANUNCIO «HOY»: solo las noticias y actividades de hoy ($hoy,
    View\DatosDelSitio::deHoy: las actividades con fecha de hoy y las noticias
    publicadas hoy), que pasan solas cada 6 s (casadelpueblo.js §5) y se
    detienen un momento al tocarlas. Cada una → su ficha (/noticias/{slug}).

    @param  bool  $siempre  true = en todos los anchos (/noticias); si no,
                            solo en el teléfono (la portada, en lugar de la
                            lista de las demás).
--}}
<div @class(['cp-hoy', 'cp-hoy--siempre' => $siempre ?? false]) data-cp-hoy data-cp-cada="6000">
  <p class="cp-hoy__cabeza"><span class="cp-hoy__luz" aria-hidden="true"></span><b data-ms-field="inicio.noticias.hoy">@msPlain('inicio.noticias.hoy', 'Hoy', ['group' => 'Portada · Noticias y actividades', 'label' => 'Anuncio «Hoy» · rótulo (en el teléfono y en el listado)'])</b><span>{{ today()->locale('es')->translatedFormat('l j \d\e F') }}</span></p>
  @if ($hoy->isEmpty())
    <p class="cp-hoy__vacio" data-ms-field="inicio.noticias.hoy_vacio">@msText('inicio.noticias.hoy_vacio', 'Hoy no hay actividades programadas.', ['group' => 'Portada · Noticias y actividades', 'label' => 'Anuncio «Hoy» · cuando hoy no hay nada'])</p>
  @else
    <ol class="cp-hoy__lista" aria-live="polite">
      @foreach ($hoy as $deHoy)
        <li data-cp-hoy-item @if (! $loop->first) hidden @endif>
          {{-- → /noticias/{slug} --}}
          <a class="cp-hoy__enlace" href="{{ route('noticias.show', $deHoy->slug) }}">
            <span class="cp-hoy__hora">{{ $deHoy->esActividad() ? $deHoy->fecha_actividad->format('H:i') : $deHoy->tipoLegible() }}</span>
            <span class="cp-hoy__titulo">{{ $deHoy->titulo }}</span>
            @if (filled($deHoy->lugar))
              <span class="cp-hoy__lugar">@include('sitio::partials.icono', ['i' => 'pin']){{ $deHoy->lugar }}</span>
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
