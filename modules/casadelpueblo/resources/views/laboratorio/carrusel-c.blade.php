{{-- CARRUSEL C · Mosaico. Hasta cinco imágenes a la vez; con más, la quinta
     dice «+N». La forma depende de cuántas haya (cp-mosaico--n1 … n5). --}}
@if ($diapositivas->isEmpty())
  @include('sitio::laboratorio.sin-datos', ['que' => 'imágenes activas en el carrusel', 'cuando' => 'una'])
@else
@php($enMosaico = $diapositivas->take(5))
<section class="cp-mosaico" aria-label="{{ $tp('inicio.carrusel.etiqueta') }}">
  <div class="cp-envoltura">
    <ul class="cp-mosaico__rejilla cp-mosaico--n{{ $enMosaico->count() }}">
      @foreach ($enMosaico as $diapositiva)
        <li>
          <button type="button" data-lab-aviso="En la página se abre en grande con su descripción y su botón, como hoy.">
            <img src="{{ $diapositiva->urlDeImagen() }}" alt="{{ $diapositiva->texto_alternativo ?: $diapositiva->titulo }}" loading="lazy" decoding="async">
            <span class="cp-mosaico__titulo">{{ $diapositiva->titulo }}</span>
            @if ($loop->last && $diapositivas->count() > 5)
              <span class="cp-mosaico__mas">+{{ $diapositivas->count() - 4 }}</span>
            @endif
          </button>
        </li>
      @endforeach
    </ul>
  </div>
</section>
@endif
