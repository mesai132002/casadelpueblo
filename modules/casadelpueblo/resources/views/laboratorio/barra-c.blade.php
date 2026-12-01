{{-- BARRA C · Una línea que se desliza. La marca y WhatsApp (botón redondo)
     arriba; las cinco secciones en una fila de botones que se desliza. --}}
<header class="cp-barra cp-barra--c" data-cp-ancla="inicio">
  <div class="cp-envoltura cp-barra__fila">
    @include('sitio::laboratorio.marca')
    {{-- → WhatsApp (Datos de la Casa) o, sin número, #escuchanos --}}
    <a class="cp-redondo cp-redondo--oro" href="{{ $whatsappOFormulario }}" aria-label="{{ $tp('inicio.hero.boton_whatsapp') }}">@include('sitio::laboratorio.icono', ['i' => 'mensaje'])</a>
  </div>
  <nav class="cp-carril" aria-label="Principal">
    <div class="cp-carril__pista">
      @foreach ($menu as $entrada)
        <a href="#{{ $entrada['ancla'] }}" @if ($loop->first) aria-current="true" @endif>{!! $tx($entrada['clave']) !!}</a>
      @endforeach
    </div>
  </nav>
</header>
