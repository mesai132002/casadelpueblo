{{-- CARRUSEL A · Tira con asomo. Imágenes en fila con la siguiente asomando;
     el título DEBAJO de la imagen. Flechas y contador: laboratorio.js
     (data-cp-tira). Tocar una imagen: en la página, el visor de hoy. --}}
@if ($diapositivas->isEmpty())
  @include('sitio::laboratorio.sin-datos', ['que' => 'imágenes activas en el carrusel', 'cuando' => 'una'])
@else
<section class="cp-tira" data-cp-tira aria-roledescription="carrusel" aria-label="{{ $tp('inicio.carrusel.etiqueta') }}">
  <div class="cp-envoltura cp-tira__cabeza">
    <p class="cp-tira__contador"><b data-cp-tira-actual>1</b> / {{ $diapositivas->count() }}</p>
    @if ($diapositivas->count() > 1)
      <div class="cp-tira__flechas">
        <button type="button" class="cp-redondo" data-cp-tira-prev aria-label="Imagen anterior">@include('sitio::laboratorio.icono', ['i' => 'izquierda'])</button>
        <button type="button" class="cp-redondo" data-cp-tira-next aria-label="Imagen siguiente">@include('sitio::laboratorio.icono', ['i' => 'derecha'])</button>
      </div>
    @endif
  </div>
  <ul class="cp-tira__pista" data-cp-tira-pista tabindex="0">
    @foreach ($diapositivas as $diapositiva)
      <li class="cp-tira__item" aria-roledescription="diapositiva" aria-label="{{ $loop->iteration }} de {{ $loop->count }}">
        <button type="button" class="cp-tira__abrir" data-lab-aviso="En la página se abre en grande con su descripción y su botón, como hoy.">
          <span class="cp-tira__imagen"><img src="{{ $diapositiva->urlDeImagen() }}" alt="{{ $diapositiva->texto_alternativo ?: $diapositiva->titulo }}" loading="lazy" decoding="async"></span>
          <span class="cp-tira__titulo">{{ $diapositiva->titulo }}</span>
          <span class="cp-tira__ver">{{ $tp('inicio.carrusel.pista') }}</span>
        </button>
      </li>
    @endforeach
  </ul>
</section>
@endif
