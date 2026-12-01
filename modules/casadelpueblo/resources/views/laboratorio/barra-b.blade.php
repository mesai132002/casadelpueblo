{{-- BARRA B · Menú a pantalla completa. «Menú» abre la hoja (laboratorio.js,
     data-cp-menu); en escritorio, el menú completo arriba y sin botón. --}}
@php($hoja = 'cp-hoja-'.\Illuminate\Support\Str::random(6))
<header class="cp-barra cp-barra--b" data-cp-menu data-cp-ancla="inicio">
  <div class="cp-envoltura cp-barra__fila">
    @include('sitio::laboratorio.marca')
    @include('sitio::laboratorio.menu-escritorio')
    <button type="button" class="cp-barra__abrir" aria-expanded="false" aria-controls="{{ $hoja }}" data-cp-menu-boton>
      <span class="cp-barra__abrir-icono" data-cp-menu-icono>@include('sitio::laboratorio.icono', ['i' => 'menu'])</span>
      <span class="lab-nuevo">Menú</span>
    </button>
  </div>
  <div class="cp-hoja" id="{{ $hoja }}" hidden data-cp-menu-hoja>
    <ol class="cp-hoja__lista">
      @foreach ($menu as $entrada)
        <li><a href="#{{ $entrada['ancla'] }}"><span class="cp-hoja__num">{{ sprintf('%02d', $loop->iteration) }}</span>{!! $tx($entrada['clave']) !!}</a></li>
      @endforeach
    </ol>
    {{-- → WhatsApp (Datos de la Casa) o, sin número, #escuchanos --}}
    <a class="cp-boton cp-boton--oro cp-boton--ancho" href="{{ $whatsappOFormulario }}">@include('sitio::laboratorio.icono', ['i' => 'mensaje']){!! $tx('inicio.hero.boton_whatsapp') !!}</a>
    <p class="cp-hoja__lugar">{!! $tx('general.marca.lugar') !!}</p>
  </div>
</header>
