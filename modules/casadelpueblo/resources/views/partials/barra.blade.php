{{--
    LA BARRA FIJA DE ARRIBA (diseño nuevo, «Barra B»): la marca y el menú.

    · En la computadora (≥ 1080 px), las cinco secciones a la vista.
    · En el teléfono y la tableta, «Menú» abre las secciones a pantalla
      completa con el botón de WhatsApp (casadelpueblo.js §2). Sin JavaScript,
      «Menú» baja a las secciones del pie (#secciones).

    Los rótulos se cambian en el panel (Contenido del sitio → General · Menú y
    General · Marca); a dónde lleva cada uno NO, a propósito: es la estructura.

    Enlaces: en la portada son anclas (#quienes-somos…); en las demás páginas
    (una noticia, el aviso de privacidad) llevan a la portada y a su sección
    ($ancla, View\DatosDelSitio). En el aviso de obra, solo la marca.
--}}
@php($obra = trim($__env->yieldContent('obra')) !== '')
<header class="cp-barra" data-cp-menu>
  <div class="cp-envoltura cp-barra__fila">
    {{-- → la portada, arriba del todo --}}
    <a class="cp-marca" href="{{ $ancla('inicio') }}">
      <span class="cp-marca__sello">@include('sitio::partials.icono', ['i' => 'casa'])</span>
      <span class="cp-marca__texto">
        <span class="cp-marca__nombre" data-ms-field="general.marca.nombre">@msText('general.marca.nombre', 'La Casa del Pueblo', ['group' => 'General · Marca', 'label' => 'Nombre (arriba a la izquierda, y en el pie)'])</span>
        <small data-ms-field="general.marca.lugar">@msText('general.marca.lugar', 'Paso de Ovejas, Veracruz', ['group' => 'General · Marca', 'label' => 'Lugar (debajo del nombre, y en la portada)'])</small>
      </span>
    </a>

    @unless ($obra)
      <nav class="cp-barra__menu" aria-label="Principal">
        {{-- → #quienes-somos · #atencion-ciudadana · #gestion-comunitaria · #noticias · #contacto (secciones de inicio.blade.php) --}}
        <a href="{{ $ancla('quienes-somos') }}">@msPlain('general.menu.quienes', 'Quiénes somos', ['group' => 'General · Menú', 'label' => 'Rótulo 1 · lleva a «Quiénes somos»'])</a>
        <a href="{{ $ancla('atencion-ciudadana') }}">@msPlain('general.menu.atencion', 'Atención ciudadana', ['group' => 'General · Menú', 'label' => 'Rótulo 2 · lleva a «Atención ciudadana»'])</a>
        <a href="{{ $ancla('gestion-comunitaria') }}">@msPlain('general.menu.gestion', 'Gestión comunitaria', ['group' => 'General · Menú', 'label' => 'Rótulo 3 · lleva a «Gestión comunitaria»'])</a>
        <a href="{{ $ancla('noticias') }}">@msPlain('general.menu.noticias', 'Noticias y actividades', ['group' => 'General · Menú', 'label' => 'Rótulo 4 · lleva a «Noticias y actividades»'])</a>
        <a href="{{ $ancla('contacto') }}">@msPlain('general.menu.contacto', 'Contacto', ['group' => 'General · Menú', 'label' => 'Rótulo 5 · lleva a «Contacto»'])</a>
      </nav>

      {{-- «Menú» (teléfono y tableta). Sin JS → #secciones (el pie). --}}
      <a class="cp-barra__abrir" href="#secciones" aria-controls="cp-hoja" data-cp-menu-boton>
        <span class="cp-barra__abrir-icono" data-cp-menu-icono>@include('sitio::partials.icono', ['i' => 'menu'])</span>
        <span data-ms-field="general.menu.boton">@msPlain('general.menu.boton', 'Menú', ['group' => 'General · Menú', 'label' => 'Botón que abre el menú (teléfono y tableta)'])</span>
      </a>
    @endunless
  </div>

  @unless ($obra)
    {{-- El menú a pantalla completa: las mismas cinco secciones, numeradas. --}}
    <div class="cp-hoja" id="cp-hoja" hidden data-cp-menu-hoja>
      <ol class="cp-hoja__lista">
        @foreach ($menu as $entrada)
          <li><a href="{{ $ancla($entrada['ancla']) }}"><span class="cp-hoja__num">{{ sprintf('%02d', $loop->iteration) }}</span>{{ microsite_plain($entrada['clave']) }}</a></li>
        @endforeach
      </ol>
      {{-- → WhatsApp (Datos de la Casa) o, sin número, el formulario --}}
      <a class="cp-boton cp-boton--oro cp-boton--ancho" href="{{ $whatsappOFormulario }}" @if ($whatsapp !== '') target="_blank" rel="noopener noreferrer" @endif>@include('sitio::partials.icono', ['i' => 'mensaje']){!! microsite_text('inicio.hero.boton_whatsapp') !!}</a>
      <p class="cp-hoja__lugar">{!! microsite_text('general.marca.lugar') !!}</p>
    </div>
  @endunless
</header>
