{{--
    EL CARRUSEL DE IMÁGENES — entre la portada y «Un espacio abierto para
    nuestra gente». Lo llena el panel → Carrusel (admin): imagen, título,
    descripción y a dónde lleva su botón.

    · En la página: la imagen con su TÍTULO encima. Se desliza con el dedo, la
      rueda o las flechas; pasa sola cada 7 s (se detiene al tocarla o con
      «reducir movimiento» del sistema).
    · Al pulsarla: se abre en grande (el <dialog id="visor"> del layout) con su
      DESCRIPCIÓN y, si tiene destino, el botón (una sección de esta página,
      una noticia o una dirección de fuera). Ver App\Models\Diapositiva.
    · Sin ninguna diapositiva activa, la banda NO se pinta.

    JS: casadelpueblo.js §2 y §3 (data-carrusel, data-abrir-*). Sin JS se
    sigue deslizando (scroll-snap) y el botón no abre nada.

    @param  \Illuminate\Support\Collection<int, \App\Models\Diapositiva>  $diapositivas
--}}
@if ($diapositivas->isNotEmpty())
  <div class="carrusel" aria-roledescription="carrusel" aria-label="@msPlain('inicio.carrusel.etiqueta', 'Imágenes de La Casa del Pueblo', ['group' => 'Portada · Carrusel', 'label' => 'Nombre del carrusel para lectores de pantalla'])" data-carrusel>
    <div class="wrap">
      <div class="carrusel__marco">
        <div class="carrusel__pista" data-carrusel-pista tabindex="0">
          @foreach ($diapositivas as $i => $diapositiva)
            @php($destino = $diapositiva->urlDeDestino())
            <figure class="carrusel__item" aria-roledescription="diapositiva" aria-label="{{ $i + 1 }} de {{ $diapositivas->count() }}" data-carrusel-item>
              <button type="button" class="carrusel__abrir"
                      data-abrir-img="{{ $diapositiva->urlDeImagen() }}"
                      data-abrir-alt="{{ $diapositiva->texto_alternativo ?: $diapositiva->titulo }}"
                      data-abrir-titulo="{{ $diapositiva->titulo }}"
                      data-abrir-descripcion="{{ $diapositiva->descripcion }}"
                      data-abrir-destino="{{ $destino }}"
                      data-abrir-rotulo="{{ $diapositiva->rotuloDeDestino() }}"
                      data-abrir-externo="{{ $diapositiva->destinoEsExterno() || $diapositiva->nueva_pestana ? '1' : '' }}">
                <img src="{{ $diapositiva->urlDeImagen() }}" alt="{{ $diapositiva->texto_alternativo ?: $diapositiva->titulo }}"
                     @if ($i > 0) loading="lazy" @endif decoding="async">
                <span class="carrusel__titulo">{{ $diapositiva->titulo }}<small>@msPlain('inicio.carrusel.pista', 'Toca la imagen para ver más', ['group' => 'Portada · Carrusel', 'label' => 'Pista debajo del título de cada imagen'])</small></span>
              </button>
            </figure>
          @endforeach
        </div>
        @if ($diapositivas->count() > 1)
          <button type="button" class="carrusel__flecha carrusel__flecha--prev" data-carrusel-prev hidden aria-label="Imagen anterior">‹</button>
          <button type="button" class="carrusel__flecha carrusel__flecha--next" data-carrusel-next hidden aria-label="Imagen siguiente">›</button>
        @endif
      </div>
      @if ($diapositivas->count() > 1)
        <ol class="carrusel__puntos" data-carrusel-puntos hidden>
          @foreach ($diapositivas as $i => $diapositiva)
            <li><button type="button" class="carrusel__punto" data-carrusel-ir="{{ $i }}" aria-label="Ver la imagen {{ $i + 1 }}"></button></li>
          @endforeach
        </ol>
      @endif
    </div>
  </div>
@endif
