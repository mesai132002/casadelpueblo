{{--
    UNA FIGURA EN MEDIO DEL TEXTO de una noticia (App\Contenido\Bloques\ImagenBloque).

        fig--{colocacion}   texto · ancha · centrada · izquierda · derecha
        fig--p-{forma}      original · 16-9 · 4-3 · 1-1 · 3-4
        fig--e-{encuadre}   centro · arriba · abajo · izquierda · derecha
        fig--entera         dentro de la forma sin cortar

    Estilos: casadelpueblo.css §14 («El cuerpo de una noticia»). La imagen
    ampliable abre el mismo visor que el carrusel (casadelpueblo.js §4,
    data-zoom). El HTML pasa
    después por el saneado de App\Contenido\CuerpoRico.
--}}
<figure class="fig fig--{{ $colocacion }} fig--p-{{ $proporcion }} fig--e-{{ $encuadre }}@if ($entera) fig--entera @endif">
    @if ($ampliable)
        <button type="button" class="fig__lupa"
                data-zoom="{{ $url }}" data-zoom-alt="{{ $alt }}"
                aria-label="Ver la imagen en grande">
            <img class="fig__imagen" src="{{ $url }}" alt="{{ $alt }}" loading="lazy" decoding="async">
        </button>
    @else
        <img class="fig__imagen" src="{{ $url }}" alt="{{ $alt }}" loading="lazy" decoding="async">
    @endif

    @if ($pie !== '' || $fuente !== '')
        <figcaption>
            @if ($pie !== '')
                <span>{{ $pie }}</span>
            @endif
            @if ($fuente !== '')
                <span class="fig__fuente">{{ $fuente }}</span>
            @endif
        </figcaption>
    @endif
</figure>
