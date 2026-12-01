{{-- CONTACTO B · Tarjeta. Los seis datos en una tarjeta guinda con forma de
     boleto (muescas y línea punteada); WhatsApp y «Cómo llegar» al pie.
     Los datos: panel → Datos de la Casa; vacío = «Por confirmar». --}}
<section class="cp-seccion cp-contacto cp-contacto--b" data-cp-ancla="contacto">
  <div class="cp-envoltura cp-contacto__rejilla">
    <div>
      <p class="cp-antetitulo">{!! $tx('general.menu.contacto') !!}</p>
      <h2 class="cp-titulo">{!! $tx('inicio.contacto.titulo') !!}</h2>
    </div>
    <div class="cp-boleto">
      <div class="cp-boleto__cabeza">
        <span class="cp-marca__sello">@include('sitio::laboratorio.icono', ['i' => 'casa'])</span>
        <span><b>{!! $tx('general.marca.nombre') !!}</b><small>{!! $tx('general.marca.lugar') !!}</small></span>
      </div>
      <dl class="cp-boleto__datos">
        @foreach (['direccion' => 'pin', 'horarios' => 'reloj', 'whatsapp' => 'mensaje', 'facebook' => 'red', 'correo' => 'correo', 'responsable' => 'persona'] as $clave => $icono)
          @php($valor = $clave === 'facebook' ? $contacto['facebook_corto'] : $contacto[$clave])
          <div>
            <dt>@include('sitio::laboratorio.icono', ['i' => $icono]){{ $rotulosDeContacto[$clave] }}</dt>
            <dd>@if ($valor !== ''){{ $valor }}@else<span class="cp-por-confirmar">Por confirmar</span>@endif</dd>
          </div>
        @endforeach
      </dl>
      <div class="cp-boleto__pie">
        <a class="cp-boton cp-boton--oro" href="{{ $whatsappOFormulario }}">@include('sitio::laboratorio.icono', ['i' => 'mensaje']){!! $tx('inicio.hero.boton_whatsapp') !!}</a>
        @if ($contacto['mapa'] !== '')
          <a class="cp-boton cp-boton--contorno" href="{{ $contacto['mapa'] }}">@include('sitio::laboratorio.icono', ['i' => 'mapa'])<span class="lab-nuevo">Cómo llegar</span></a>
        @endif
      </div>
    </div>
  </div>
</section>
