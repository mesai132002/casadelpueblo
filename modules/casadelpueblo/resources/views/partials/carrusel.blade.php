{{--
    EL CARRUSEL DE IMÁGENES (diseño nuevo, «Carrusel B · historias») — entre
    la portada y «Quiénes somos». Lo llena el panel → Carrusel (admin):
    imagen, título, descripción y a dónde lleva su botón.

    · Barras arriba que se llenan en 7 s: cada imagen pasa sola a la siguiente.
    · TRES ZONAS INVISIBLES, sin botones a la vista: el borde IZQUIERDO
      regresa, el DERECHO avanza (y el paso se detiene 9 s para verla con
      calma) y el CENTRO abre la imagen en grande (el visor del molde) con su
      DESCRIPCIÓN y, si tiene destino, su botón (una sección de esta página,
      una noticia o una dirección de fuera). En la computadora, al pasar el
      ratón por un borde asoma su flecha; en el teléfono, nada.
    · NO se detiene por tener el ratón encima ni el foco; solo un toque en un
      borde (9 s), el visor abierto y «reducir movimiento» del sistema.
    · Sin ninguna diapositiva activa, la banda NO se pinta.

    JS: casadelpueblo.js §3 (data-cp-historias). Sin JS se ve la primera
    imagen con su título. Los datos del visor van en cada figura
    (data-visor-*, App\Models\Diapositiva).

    @param  \Illuminate\Support\Collection<int, \App\Models\Diapositiva>  $diapositivas
--}}
@if ($diapositivas->isNotEmpty())
<section class="cp-historias" data-cp-historias aria-roledescription="carrusel" aria-label="@msPlain('inicio.carrusel.etiqueta', 'Imágenes de La Casa del Pueblo', ['group' => 'Portada · Carrusel', 'label' => 'Nombre del carrusel para lectores de pantalla'])">
  <div class="cp-envoltura">
    <div class="cp-historias__marco">
      <ol class="cp-historias__barras" aria-hidden="true">
        @foreach ($diapositivas as $diapositiva)
          <li @class(['es-actual' => $loop->first])><span></span></li>
        @endforeach
      </ol>
      <p class="cp-historias__firma" aria-hidden="true"><span class="cp-marca__sello">@include('sitio::partials.icono', ['i' => 'casa'])</span>{!! microsite_text('general.marca.nombre') !!}</p>
      @foreach ($diapositivas as $diapositiva)
        <figure class="cp-historias__item" data-cp-historia aria-roledescription="diapositiva" aria-label="{{ $loop->iteration }} de {{ $loop->count }}"
                data-visor-img="{{ $diapositiva->urlDeImagen() }}"
                data-visor-alt="{{ $diapositiva->texto_alternativo ?: $diapositiva->titulo }}"
                data-visor-titulo="{{ $diapositiva->titulo }}"
                data-visor-descripcion="{{ $diapositiva->descripcion }}"
                data-visor-destino="{{ $diapositiva->urlDeDestino() }}"
                data-visor-rotulo="{{ $diapositiva->rotuloDeDestino() }}"
                data-visor-externo="{{ $diapositiva->destinoEsExterno() || $diapositiva->nueva_pestana ? '1' : '' }}"
                @if (! $loop->first) hidden @endif>
          <img src="{{ $diapositiva->urlDeImagen() }}" alt="{{ $diapositiva->texto_alternativo ?: $diapositiva->titulo }}" decoding="async" @if (! $loop->first) loading="lazy" @endif>
          <figcaption>
            <b>{{ $diapositiva->titulo }}</b>
            <span class="cp-historias__pista">@include('sitio::partials.icono', ['i' => 'info'])@msPlain('inicio.carrusel.pista', 'Toca la imagen para ver más', ['group' => 'Portada · Carrusel', 'label' => 'Pista debajo del título de cada imagen'])</span>
          </figcaption>
        </figure>
      @endforeach
      {{-- Las tres zonas (sin JS no hacen nada: el guion las enciende). --}}
      <button type="button" class="cp-historias__zona cp-historias__zona--centro" data-cp-historias-abrir hidden aria-label="Ver la imagen en grande, con su descripción"></button>
      @if ($diapositivas->count() > 1)
        <button type="button" class="cp-historias__zona cp-historias__zona--prev" data-cp-historias-prev hidden aria-label="Imagen anterior"></button>
        <button type="button" class="cp-historias__zona cp-historias__zona--next" data-cp-historias-next hidden aria-label="Imagen siguiente"></button>
      @endif
    </div>
  </div>
</section>
@endif
