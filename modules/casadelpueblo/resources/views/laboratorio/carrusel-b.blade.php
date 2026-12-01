{{-- CARRUSEL B · Historias (la elegida). Barras arriba que se llenan en 7 s.
     Tres zonas: el borde IZQUIERDO regresa, el DERECHO avanza (y el paso
     solo se detiene un momento, 9 s, para verla con calma) y el CENTRO abre
     la imagen en grande con su descripción y su botón (laboratorio/visor).
     También se detiene mientras el visor está abierto. NO se detiene por
     tener el ratón encima ni el foco (report, «Details for …/muestra» 2).
     SIN BOTONES A LA VISTA (punto 1): las tres zonas son invisibles; en la
     computadora, al pasar el ratón por un borde asoma su flecha y el cursor
     cambia; en el teléfono no asoma nada. «Toca la imagen…» es una pista
     (no un botón): tocarla cae en la zona del centro.
     laboratorio.js §5 (data-cp-historias). Los datos del visor van en cada
     figura (data-visor-*): panel → Carrusel. --}}
@if ($diapositivas->isEmpty())
  @include('sitio::laboratorio.sin-datos', ['que' => 'imágenes activas en el carrusel', 'cuando' => 'una'])
@else
<section class="cp-historias" data-cp-historias aria-roledescription="carrusel" aria-label="{{ $tp('inicio.carrusel.etiqueta') }}">
  <div class="cp-envoltura">
    <div class="cp-historias__marco">
      <ol class="cp-historias__barras" aria-hidden="true">
        @foreach ($diapositivas as $diapositiva)
          <li @class(['es-actual' => $loop->first])><span></span></li>
        @endforeach
      </ol>
      <p class="cp-historias__firma"><span class="cp-marca__sello">@include('sitio::laboratorio.icono', ['i' => 'casa'])</span>{!! $tx('general.marca.nombre') !!}</p>
      @foreach ($diapositivas as $diapositiva)
        <figure class="cp-historias__item" data-cp-historia aria-roledescription="diapositiva" aria-label="{{ $loop->iteration }} de {{ $loop->count }}"
                data-visor-img="{{ $diapositiva->urlDeImagen() }}"
                data-visor-alt="{{ $diapositiva->texto_alternativo ?: $diapositiva->titulo }}"
                data-visor-titulo="{{ $diapositiva->titulo }}"
                data-visor-descripcion="{{ $diapositiva->descripcion }}"
                data-visor-destino="{{ $diapositiva->urlDeDestino() }}"
                data-visor-rotulo="{{ $diapositiva->rotuloDeDestino() }}"
                @if (! $loop->first) hidden @endif>
          <img src="{{ $diapositiva->urlDeImagen() }}" alt="{{ $diapositiva->texto_alternativo ?: $diapositiva->titulo }}" decoding="async" @if (! $loop->first) loading="lazy" @endif>
          <figcaption>
            <b>{{ $diapositiva->titulo }}</b>
            <span class="cp-historias__pista">@include('sitio::laboratorio.icono', ['i' => 'info']){{ $tp('inicio.carrusel.pista') }}</span>
          </figcaption>
        </figure>
      @endforeach
      <button type="button" class="cp-historias__zona cp-historias__zona--centro" data-cp-historias-abrir aria-label="Ver la imagen en grande, con su descripción"></button>
      @if ($diapositivas->count() > 1)
        <button type="button" class="cp-historias__zona cp-historias__zona--prev" data-cp-historias-prev aria-label="Imagen anterior"></button>
        <button type="button" class="cp-historias__zona cp-historias__zona--next" data-cp-historias-next aria-label="Imagen siguiente"></button>
      @endif
    </div>
  </div>
</section>
@endif
