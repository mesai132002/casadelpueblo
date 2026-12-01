{{-- EL VISOR: la imagen del carrusel abierta en grande con su título, su
     descripción y su botón (el «modo información» de hoy). <dialog> nativo
     con showModal(): Esc lo cierra y el foco vuelve a donde estaba.
     Uno por página, dentro de un `.cp` para tomar sus colores y letras.
     Lo llena laboratorio.js §5 (carrusel B, zona central y «Toca…»). --}}
<dialog class="cp-visor" data-cp-visor aria-label="Imagen del carrusel">
  <button type="button" class="cp-visor__cerrar" data-cp-visor-cerrar aria-label="Cerrar la imagen">@include('sitio::laboratorio.icono', ['i' => 'cerrar'])</button>
  <img class="cp-visor__img" alt="" data-cp-visor-img>
  <div class="cp-visor__texto">
    <h2 class="cp-visor__titulo" data-cp-visor-titulo></h2>
    <p class="cp-visor__descripcion" data-cp-visor-descripcion></p>
    <a class="cp-boton cp-boton--oro" href="#" data-cp-visor-destino hidden></a>
  </div>
</dialog>
