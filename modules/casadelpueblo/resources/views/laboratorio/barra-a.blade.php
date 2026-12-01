{{-- BARRA A · Pestañas abajo. Arriba: la marca y «Escríbenos» (→ #escuchanos).
     Las pestañas son barra-a-pestanas (van al FINAL de la página para quedarse
     pegadas abajo al deslizar). En escritorio: el menú completo arriba. --}}
<header class="cp-barra cp-barra--a" data-cp-ancla="inicio">
  <div class="cp-envoltura cp-barra__fila">
    @include('sitio::laboratorio.marca')
    @include('sitio::laboratorio.menu-escritorio')
    <a class="cp-boton cp-boton--oro cp-boton--chico" href="#escuchanos"><span class="lab-nuevo">Escríbenos</span></a>
  </div>
</header>
