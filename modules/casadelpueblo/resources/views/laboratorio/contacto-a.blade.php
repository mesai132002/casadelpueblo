{{-- CONTACTO A · Botones grandes. Primero lo que se toca (WhatsApp, Facebook,
     correo), después lo que se lee (dirección, horarios, responsable) con
     «Cómo llegar» (texto NUEVO) → Google Maps con la dirección. Los datos:
     panel → Datos de la Casa; vacío = «Por confirmar». --}}
<section class="cp-seccion cp-contacto cp-contacto--a" data-cp-ancla="contacto">
  <div class="cp-envoltura">
    <p class="cp-antetitulo">{!! $tx('general.menu.contacto') !!}</p>
    <h2 class="cp-titulo">{!! $tx('inicio.contacto.titulo') !!}</h2>

    {{-- WhatsApp (dorado), las REDES ($redes en SitioController: hoy solo
         Facebook; cada red nueva es una fila allí y un campo en Datos de la
         Casa) y el correo. La rejilla se reparte sola con 3, 4 o 6 botones. --}}
    @php
        $acciones = [['clave' => 'whatsapp', 'rotulo' => $rotulosDeContacto['whatsapp'], 'icono' => 'mensaje', 'url' => $whatsapp, 'valor' => $contacto['whatsapp'], 'clase' => 'cp-accion--oro']];
        foreach ($redes as $red) {
            if (($red['siempre'] ?? false) || $red['url'] !== '') {
                $acciones[] = $red + ['clase' => ''];
            }
        }
        $acciones[] = ['clave' => 'correo', 'rotulo' => $rotulosDeContacto['correo'], 'icono' => 'correo', 'url' => $contacto['correo'] !== '' ? 'mailto:'.$contacto['correo'] : '', 'valor' => $contacto['correo'], 'clase' => ''];
    @endphp
    <div class="cp-contacto__acciones">
      @foreach ($acciones as $accion)
        <a class="cp-accion {{ $accion['clase'] }}" href="{{ $accion['url'] !== '' ? $accion['url'] : '#contacto' }}" @if ($accion['url'] === '') aria-disabled="true" @endif>
          @include('sitio::laboratorio.icono', ['i' => $accion['icono']])
          <span class="cp-accion__rotulo">{{ $accion['rotulo'] }}</span>
          <span class="cp-accion__valor">@if ($accion['valor'] !== ''){{ $accion['valor'] }}@else<span class="cp-por-confirmar">Por confirmar</span>@endif</span>
        </a>
      @endforeach
    </div>

    <div class="cp-lugar">
      <dl>
        @foreach (['direccion' => 'pin', 'horarios' => 'reloj', 'responsable' => 'persona'] as $clave => $icono)
          <div class="cp-dato">
            <dt>@include('sitio::laboratorio.icono', ['i' => $icono]){{ $rotulosDeContacto[$clave] }}</dt>
            <dd>@if ($contacto[$clave] !== ''){{ $contacto[$clave] }}@else<span class="cp-por-confirmar">Por confirmar</span>@endif</dd>
          </div>
        @endforeach
      </dl>
      @if ($contacto['mapa'] !== '')
        {{-- → Google Maps (fuera del sitio, otra pestaña) --}}
        <a class="cp-boton cp-boton--linea" href="{{ $contacto['mapa'] }}">@include('sitio::laboratorio.icono', ['i' => 'mapa'])<span class="lab-nuevo">Cómo llegar</span></a>
      @else
        <p class="lab-sin-datos lab-sin-datos--chico">«Cómo llegar» sale aquí cuando haya dirección en Datos de la Casa.</p>
      @endif
    </div>
  </div>
</section>
