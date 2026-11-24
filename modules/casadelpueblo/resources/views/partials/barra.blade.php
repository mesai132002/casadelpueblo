{{--
    LA BARRA FIJA DE ARRIBA (la del boceto): la marca y las cinco anclas.

    Los rótulos se cambian en el panel (Contenido del sitio → General · Menú);
    a dónde lleva cada uno NO, a propósito: es la estructura de la página.

    Enlaces: en la portada son anclas (#quienes-somos…); en las demás páginas
    (una noticia, el aviso de privacidad) llevan a la portada y a su sección.
--}}
@php
    $enPortada = request()->routeIs('sitio.inicio', 'sitio.preview.inicio');
    $ancla = static fn (string $seccion): string => $enPortada ? '#'.$seccion : url('/').'#'.$seccion;
@endphp
<header class="top">
  <div class="wrap bar">
    {{-- → la portada (arriba del todo) --}}
    <a class="logo" href="{{ $ancla('inicio') }}"><span data-ms-field="general.marca.nombre">@msText('general.marca.nombre', 'La Casa del Pueblo', ['group' => 'General · Marca', 'label' => 'Nombre (arriba a la izquierda)'])</span><small data-ms-field="general.marca.lugar">@msText('general.marca.lugar', 'Paso de Ovejas, Veracruz', ['group' => 'General · Marca', 'label' => 'Lugar (debajo del nombre)'])</small></a>
    <nav aria-label="Principal">
      {{-- → #quienes-somos · #atencion-ciudadana · #gestion-comunitaria · #noticias · #contacto (secciones de inicio.blade.php) --}}
      <a href="{{ $ancla('quienes-somos') }}">@msPlain('general.menu.quienes', 'Quiénes somos', ['group' => 'General · Menú', 'label' => 'Rótulo 1 · lleva a «Quiénes somos»'])</a>
      <a href="{{ $ancla('atencion-ciudadana') }}">@msPlain('general.menu.atencion', 'Atención ciudadana', ['group' => 'General · Menú', 'label' => 'Rótulo 2 · lleva a «Atención ciudadana»'])</a>
      <a href="{{ $ancla('gestion-comunitaria') }}">@msPlain('general.menu.gestion', 'Gestión comunitaria', ['group' => 'General · Menú', 'label' => 'Rótulo 3 · lleva a «Gestión comunitaria»'])</a>
      <a href="{{ $ancla('noticias') }}">@msPlain('general.menu.noticias', 'Noticias y actividades', ['group' => 'General · Menú', 'label' => 'Rótulo 4 · lleva a «Noticias y actividades»'])</a>
      <a href="{{ $ancla('contacto') }}">@msPlain('general.menu.contacto', 'Contacto', ['group' => 'General · Menú', 'label' => 'Rótulo 5 · lleva a «Contacto»'])</a>
    </nav>
  </div>
</header>
