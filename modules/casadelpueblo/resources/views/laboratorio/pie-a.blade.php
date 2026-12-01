{{-- PIE A · Pie completo. La tira de papel picado lo remata; el nombre en
     grande, las secciones (rótulos del menú), las formas de contacto YA
     LLENAS en Datos de la Casa, la aclaración y «Arriba» (→ #inicio).
     «Secciones» y «Arriba» son textos NUEVOS. --}}
@php($copyright = trim(microsite_plain('general.pie.copyright', '')))
<footer class="cp-pie">
  <div class="cp-picado cp-picado--arriba" aria-hidden="true"></div>
  <div class="cp-envoltura cp-pie__rejilla">
    <div class="cp-pie__marca">
      <p class="cp-pie__nombre">{!! $tx('general.marca.nombre') !!}</p>
      <p>{!! $tx('general.marca.lugar') !!}</p>
      <p class="cp-pie__firma">{!! $tx('general.pie.firma') !!}</p>
    </div>
    <nav aria-label="Secciones">
      <p class="cp-pie__titulo"><span class="lab-nuevo">Secciones</span></p>
      <ul>
        @foreach ($menu as $entrada)
          <li><a href="#{{ $entrada['ancla'] }}">{!! $tx($entrada['clave']) !!}</a></li>
        @endforeach
      </ul>
    </nav>
    <div>
      <p class="cp-pie__titulo">{!! $tx('general.menu.contacto') !!}</p>
      <ul>
        @if ($whatsapp !== '')
          <li><a href="{{ $whatsapp }}">@include('sitio::laboratorio.icono', ['i' => 'mensaje']){{ $contacto['whatsapp'] }}</a></li>
        @endif
        @if ($contacto['facebook'] !== '')
          <li><a href="{{ $contacto['facebook'] }}">@include('sitio::laboratorio.icono', ['i' => 'red']){{ $contacto['facebook_corto'] }}</a></li>
        @endif
        @if ($contacto['correo'] !== '')
          <li><a href="mailto:{{ $contacto['correo'] }}">@include('sitio::laboratorio.icono', ['i' => 'correo']){{ $contacto['correo'] }}</a></li>
        @endif
        {{-- Sin ningún dato todavía: el formulario. --}}
        @if ($whatsapp === '' && $contacto['facebook'] === '' && $contacto['correo'] === '')
          <li><a href="#escuchanos">@include('sitio::laboratorio.icono', ['i' => 'charla']){!! $tx('inicio.hero.boton_solicitud') !!}</a></li>
        @endif
      </ul>
    </div>
  </div>
  <div class="cp-envoltura cp-pie__legal">
    <div>
      <p>{!! $tx('general.pie.aclaracion') !!}</p>
      <p>{{ $copyright !== '' ? $copyright : '© '.now()->year.' La Casa del Pueblo' }} · <a href="{{ route('aviso-de-privacidad') }}">{{ $tp('general.pie.privacidad') }}</a></p>
    </div>
    <a class="cp-pie__arriba" href="#inicio">@include('sitio::laboratorio.icono', ['i' => 'arriba'])<span class="lab-nuevo">Arriba</span></a>
  </div>
</footer>
