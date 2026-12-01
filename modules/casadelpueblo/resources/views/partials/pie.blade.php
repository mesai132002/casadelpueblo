{{--
    EL PIE (diseño nuevo, «Pie A»): la tira de papel picado lo remata; el
    nombre en grande, las secciones (los rótulos del menú), las formas de
    contacto YA LLENAS en Datos de la Casa, la aclaración y «Arriba».

    · En el teléfono: el nombre a lo ancho; secciones y contacto en dos
      columnas. En pantallas anchas, tres columnas.
    · La aclaración se mantiene a propósito: el sitio NO sustituye a las
      oficinas del Ayuntamiento (Contenido del sitio → General · Pie de página).
    · #secciones: a donde baja «Menú» de la barra cuando no hay JavaScript.
    · En el aviso de obra, sin secciones, sin contacto y sin el enlace al aviso
      de privacidad (todavía llevarían a la portada en obra).
--}}
@php
    $obra = trim($__env->yieldContent('obra')) !== '';
    $copyright = trim(microsite_plain('general.pie.copyright', ''));
    $externo = 'target="_blank" rel="noopener noreferrer"';
@endphp
<footer class="cp-pie">
  <div class="cp-picado cp-picado--arriba" aria-hidden="true"></div>
  <div class="cp-envoltura cp-pie__rejilla">
    <div class="cp-pie__marca">
      <p class="cp-pie__nombre">{!! microsite_text('general.marca.nombre') !!}</p>
      <p>{!! microsite_text('general.marca.lugar') !!}</p>
      <p class="cp-pie__firma" data-ms-field="general.pie.firma">@msText('general.pie.firma', '<strong>La Casa del Pueblo · Paso de Ovejas, Veracruz.</strong> Aquí tu voz cuenta.', ['group' => 'General · Pie de página', 'label' => 'Firma'])</p>
    </div>

    @unless ($obra)
      <nav id="secciones" aria-labelledby="secciones-titulo">
        <p class="cp-pie__titulo" id="secciones-titulo" data-ms-field="general.pie.secciones">@msPlain('general.pie.secciones', 'Secciones', ['group' => 'General · Pie de página', 'label' => 'Título de la lista de secciones'])</p>
        <ul>
          {{-- → las cinco secciones de la portada --}}
          @foreach ($menu as $entrada)
            <li><a href="{{ $ancla($entrada['ancla']) }}">{{ microsite_plain($entrada['clave']) }}</a></li>
          @endforeach
        </ul>
      </nav>

      <div>
        <p class="cp-pie__titulo">{{ microsite_plain('general.menu.contacto') }}</p>
        <ul>
          {{-- Solo lo que ya está lleno en Datos de la Casa (fuera del sitio, otra pestaña). --}}
          @if ($whatsapp !== '')
            <li><a href="{{ $whatsapp }}" {!! $externo !!}>@include('sitio::partials.icono', ['i' => 'mensaje']){{ $contacto['whatsapp'] }}</a></li>
          @endif
          @if ($contacto['facebook'] !== '')
            <li><a href="{{ $contacto['facebook'] }}" {!! $externo !!}>@include('sitio::partials.icono', ['i' => 'red']){{ $contacto['facebook_corto'] }}</a></li>
          @endif
          @if ($contacto['correo'] !== '')
            <li><a href="mailto:{{ $contacto['correo'] }}">@include('sitio::partials.icono', ['i' => 'correo']){{ $contacto['correo'] }}</a></li>
          @endif
          {{-- Sin ningún dato todavía: → el formulario. --}}
          @if ($whatsapp === '' && $contacto['facebook'] === '' && $contacto['correo'] === '')
            <li><a href="{{ $ancla('escuchanos') }}">@include('sitio::partials.icono', ['i' => 'charla']){!! microsite_text('inicio.hero.boton_solicitud') !!}</a></li>
          @endif
        </ul>
      </div>
    @endunless
  </div>

  <div class="cp-envoltura cp-pie__legal">
    <div>
      <p data-ms-field="general.pie.aclaracion">@msText('general.pie.aclaracion', 'Este sitio no sustituye a las oficinas oficiales del Ayuntamiento.', ['group' => 'General · Pie de página', 'label' => 'Aclaración (qué es este sitio)'])</p>
      <p>
        {{-- Vacío en el panel = «© » y el año, que se actualiza solo. --}}
        {{ $copyright !== '' ? $copyright : '© '.now()->year.' La Casa del Pueblo' }}
        @unless ($obra)
          {{-- → /aviso-de-privacidad --}}
          · <a href="{{ route('aviso-de-privacidad') }}">@msPlain('general.pie.privacidad', 'Aviso de privacidad', ['group' => 'General · Pie de página', 'label' => 'Enlace al aviso de privacidad'])</a>
        @endunless
      </p>
    </div>
    {{-- → arriba del todo (id="arriba" del molde) --}}
    <a class="cp-pie__arriba" href="#arriba" data-cp-arriba>@include('sitio::partials.icono', ['i' => 'arriba'])<span data-ms-field="general.pie.arriba">@msPlain('general.pie.arriba', 'Arriba', ['group' => 'General · Pie de página', 'label' => 'Botón «Arriba» (sube al principio de la página)'])</span></a>
  </div>
</footer>
