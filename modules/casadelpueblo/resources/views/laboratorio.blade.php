<!DOCTYPE html>
<html lang="es-MX">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Laboratorio de diseño · La Casa del Pueblo</title>
{{-- Página de trabajo: ni buscadores ni vista previa al compartirla. --}}
<meta name="robots" content="noindex, nofollow">
<link rel="icon" href="{{ module_asset('casadelpueblo', 'imagenes/favicon.svg') }}" type="image/svg+xml">
{{--
    LAS LETRAS DE LAS TRES PAREJAS, una hoja por pareja: si Google rechazara
    una, las otras dos siguen cargando.
      Plaza   Alegreya (titulares) + Atkinson Hyperlegible (texto)
      Cartel  Archivo, angosta en titulares y normal en el texto
      Hoy     Fraunces + Nunito Sans (las del sitio, para comparar)
    Las del laboratorio mismo (su barra y sus fichas) son las de Plaza.
--}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Alegreya:ital,wght@0,500;0,700;0,800;1,500;1,700&family=Atkinson+Hyperlegible:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,400..900&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,600;0,9..144,800;1,9..144,600&family=Nunito+Sans:wght@400;600;700&display=swap" rel="stylesheet">
{{-- SOLO la hoja del laboratorio. casadelpueblo.css NO se carga aquí (sus
     reglas de section, h2, form… pisarían las propuestas), y el sitio no
     carga esta: los dos no se tocan. --}}
<link rel="stylesheet" href="{{ module_asset('casadelpueblo', 'css/laboratorio.css') }}">
</head>
{{--
    ═════════════════════════════════════════════════════════════════════════
    EL LABORATORIO DE DISEÑO (/experimentar-diseno)
    ═════════════════════════════════════════════════════════════════════════
    La portada con OTRO diseño, para elegir sección por sección antes de
    tocar la de verdad. Mismos colores (los del boceto, sin uno nuevo), otras
    letras y otra organización.

    · Se llega por el panel (menú → «Laboratorio de diseño») y solo con sesión
      (SitioController::laboratorio).
    · LOS TEXTOS SON LOS DE VERDAD: se leen por su clave con microsite_text()
      / microsite_plain() — lo publicado en el panel, o el de fábrica —. Por
      eso aquí NO hay ni una directiva del motor: esta página no añade campos
      al panel. Lo que una propuesta necesita y hoy no existe (un rótulo
      corto, «Siguiente»…) lleva la clase `lab-nuevo` y se ve subrayado.
    · Las propuestas usan clases `cp-` y viven dentro de `.cp`; lo del
      laboratorio (barra, fichas, marcos), clases `lab-`. Todo en
      laboratorio.css y laboratorio.js.
    · Cada propuesta se pinta dentro de un MARCO que toma el ancho de la vista
      elegida (teléfono 375, tableta 768, escritorio). Las propuestas usan
      consultas de contenedor (@container), no de pantalla: se acomodan al
      marco, así que lo que se ve en «Teléfono» es lo que verá un teléfono.
    · Los enlaces no salen de aquí y el formulario no envía nada.

    Las propuestas, una por archivo: laboratorio/<sección>-<letra>.blade.php.
--}}
@php
    // Los textos ($tx, $tp) y lo que se deriva de ellos ($tarjetas, $menu,
    // $palabrasClave…) llegan armados de SitioController::paginaDeTrabajo(),
    // compartidos con la muestra (laboratorio-muestra.blade.php).

    /*
     * LAS SECCIONES Y SUS PROPUESTAS. Cada propuesta: letra, nombre, vista
     * parcial, qué resuelve, cómo queda en el teléfono y su cuidado.
     */
    $secciones = [
        ['id' => 'barra', 'nombre' => 'La barra de arriba',
         'hoy' => 'El nombre y las cinco anclas. En el teléfono los cinco rótulos se apilan en dos o tres renglones debajo del nombre, y como la barra va fija, ocupa casi un tercio de la pantalla todo el tiempo.',
         'propuestas' => [
            ['A', 'Pestañas abajo', 'barra-a', 'Arriba solo el nombre y un botón para escribir; las secciones bajan a una barra de pestañas con ícono, justo donde llega el pulgar. La pantalla queda libre para el contenido.',
             'Cinco pestañas con ícono y nombre corto, siempre a la vista, como en las aplicaciones que ya usan (WhatsApp, Facebook).',
             'Los nombres cortos («Nosotros», «Comunidades»…) son textos nuevos. En escritorio no hay pestañas: el menú va arriba, completo.', ['relleno', 'barra-a-pestanas']],
            ['B', 'Menú a pantalla completa', 'barra-b', 'Un solo botón «Menú» (con la palabra, no solo las tres rayas: se entiende a cualquier edad) que abre las secciones en grande, numeradas, con el botón de WhatsApp al final.',
             'La barra mide lo mismo que el nombre: 64 px. El menú abierto ocupa toda la pantalla y se lee sin forzar la vista.',
             'Las secciones quedan escondidas hasta tocar «Menú»: hay quien no lo abre nunca.', ['relleno']],
            ['C', 'Una línea que se desliza', 'barra-c', 'El nombre arriba y, debajo, las cinco secciones en una sola fila de botones que se desliza de lado; WhatsApp como botón redondo dorado.',
             'Dos renglones fijos (unos 120 px) en vez de tres o cuatro. Se ve que hay más secciones porque la última se corta en el borde.',
             'Ocupa más alto que A o B. Las secciones del final se ven solo al deslizar.', ['relleno']],
         ]],
        ['id' => 'portada', 'nombre' => 'La portada',
         'hoy' => 'Fondo guinda, titular enorme, el texto, tres botones del mismo tamaño en fila y la burbuja dorada con la cita al lado. En el teléfono los tres botones se apilan y la burbuja queda al final.',
         'propuestas' => [
            ['A', 'Plaza', 'portada-a', 'Un solo botón principal (WhatsApp) y los otros dos como enlaces con flecha: queda claro qué hacer primero. La última palabra del titular se subraya a mano en dorado, arriba asoma una tira de papel picado y las cuatro palabras clave cierran la portada como una franja.',
             'El botón de WhatsApp ocupa todo el ancho, al alcance del pulgar. La cita va después, como en el sitio de hoy, pero más corta de alto.',
             'El subrayado toma la última palabra del titular: si el titular cambia, se mueve solo, pero conviene que esa palabra sea la importante.'],
            ['B', 'Conversación', 'portada-b', 'La portada como un chat de WhatsApp: la Casa «escribe» la cita y pregunta en qué ayudar, y la persona responde tocando una opción que la lleva al formulario con el tema ya elegido o a la ubicación.',
             'Es lo primero que se ve después del titular. Las respuestas son botones grandes; el de WhatsApp cierra la ventana del chat.',
             'La pregunta y las dos respuestas son textos nuevos. Parece un chat, pero no lo es: hay que cuidar que nadie espere respuesta ahí mismo.'],
            ['C', 'Con foto', 'portada-c', 'La primera imagen del carrusel se vuelve la cara de la portada: la gente reconoce el lugar antes de leer. El texto queda a un lado (escritorio) o debajo (teléfono).',
             'La foto arriba, a lo ancho, con su título encima; luego el titular y los botones.',
             'Depende de que haya una buena foto en el carrusel: sin ninguna, sale un hueco con el dibujo del sitio.'],
         ]],
        ['id' => 'carrusel', 'nombre' => 'El carrusel',
         'hoy' => 'Una imagen a la vez con el título encima, flechas y puntos; pasa sola cada 7 segundos. Al tocarla se abre en grande con su descripción y su botón (eso no cambia en ninguna propuesta).',
         'propuestas' => [
            ['A', 'Tira con asomo', 'carrusel-a', 'Las imágenes en fila, con la siguiente asomando por el borde: se entiende sin explicarlo que hay más y que se desliza. El título va DEBAJO de la imagen, sobre blanco, y se lee siempre.',
             'Cada imagen ocupa el 84 % del ancho. Arriba, «1 / 3» y las flechas.',
             'No pasa sola: la mueve la persona (es más tranquilo, y cumple mejor con quien pide menos movimiento).'],
            ['B', 'Historias', 'carrusel-b', 'Como los estados de WhatsApp o las historias de Facebook: barras arriba que se llenan, el borde derecho avanza y el izquierdo regresa (y el paso solo se detiene 9 s para verla con calma), y el centro abre la imagen en grande con su descripción y su botón. Lo conoce todo el mundo.',
             'Vertical (4:5): aprovecha toda la pantalla del teléfono.',
             'En escritorio se vuelve una banda ancha. Las fotos verticales lucen; las muy horizontales se recortan por los lados.'],
            ['C', 'Mosaico', 'carrusel-c', 'Todas las imágenes a la vez, en un mosaico: la primera grande y las demás alrededor. Nada se mueve solo y nada queda escondido.',
             'La primera a lo ancho y las demás de dos en dos.',
             'Con más de cinco imágenes se ven cinco y la última dice «+2». Los títulos van más pequeños.'],
         ]],
        ['id' => 'somos', 'nombre' => 'Quiénes somos',
         'hoy' => 'El titular y cuatro párrafos repartidos en dos columnas iguales; la transparencia es un párrafo más, con su palabra en negritas.',
         'propuestas' => [
            ['A', 'Editorial con sello', 'somos-a', 'El primer párrafo crece y se lee como una entrada de revista; los otros dos van más pequeños, y la transparencia se separa en un recuadro dorado con un escudo: se ve que es una aclaración seria, no un párrafo más.',
             'Todo en una columna; el recuadro de transparencia queda al final, imposible de saltar.',
             'En escritorio el titular se queda quieto a la izquierda mientras se lee la derecha.'],
            ['B', 'Carta', 'somos-b', 'Los párrafos como una carta de la Casa a su gente, sobre una hoja con su timbre y firmada como la cita de la portada. Cercano y humano.',
             'La hoja ocupa el ancho con un margen; el timbre asoma arriba a la derecha.',
             'La firma es la de la cita de la portada («La Casa del Pueblo»): si una cambia, cambian las dos.'],
         ]],
        ['id' => 'atencion', 'nombre' => 'Atención ciudadana',
         'hoy' => 'Seis tarjetas de texto con un borde de color a la izquierda, en dos o tres columnas; en el teléfono, una debajo de otra (seis pantallas de alto).',
         'propuestas' => [
            ['A', 'Mosaico con íconos', 'atencion-a', 'Cada tema con su ícono y su número, en mosaico: se recorre de un vistazo, y el ícono ayuda a quien lee poco.',
             'Dos columnas: las seis caben en poco más de una pantalla.',
             'Los íconos van por posición (1 = charla, 2 = brote…): si se cambia el tema de una tarjeta en el panel, su ícono no cambia.'],
            ['B', 'Lista que se abre', 'atencion-b', 'Seis renglones con ícono que se abren al tocarlos; dentro, la explicación y un botón «Pedir orientación sobre esto» que lleva al formulario con ese tema ya elegido.',
             'Cerrada mide lo que una tarjeta de hoy. Lleva directo de «esto me interesa» a escribir.',
             'Hay que tocar para leer cada explicación. El botón de dentro es un texto nuevo.'],
         ]],
        ['id' => 'comunidades', 'nombre' => 'Gestión comunitaria',
         'hoy' => 'El titular, el texto y las localidades como píldoras pequeñas, una tras otra. No hacen nada al tocarlas.',
         'propuestas' => [
            ['A', 'Letrero', 'comunidades-a', 'Las localidades en grande, numeradas, como un letrero de camino; la cabecera en guinda. Tocar una lleva al formulario con la localidad ya escrita: «soy de aquí y quiero decir algo».',
             'Una por renglón, del tamaño de un dedo (60 px). Ocho localidades caben en una pantalla.',
             'Con muchas más localidades (40, 60) la lista se hace larga: entonces convendría la B o un buscador.'],
            ['B', 'Cinta que corre', 'comunidades-b', 'Una cifra grande («8 localidades») y las comunidades pasando despacio en una cinta, como un anuncio de pueblo en pueblo. Cada una lleva al formulario, como en A.',
             'La cinta cruza toda la pantalla; se detiene al tocarla y con su botón de pausa.',
             'Se mueve sola: con «reducir movimiento» en el teléfono se queda quieta, en renglones.'],
         ]],
        ['id' => 'noticias', 'nombre' => 'Noticias y actividades',
         'hoy' => 'Una lista de recuadros con el tipo, el título, la fecha y el resumen. La imagen de portada de cada noticia no se ve en la portada.',
         'propuestas' => [
            ['A', 'Destacada y lista', 'noticias-a', 'La más reciente en grande con su imagen; las demás en renglones con la fecha como hoja de calendario (día y mes) para saber de un vistazo cuándo es.',
             'La destacada a lo ancho; las otras, renglones de 64 px de fecha + título.',
             'Sin imagen de portada sale el dibujo del sitio en su lugar: luce más con foto.'],
            ['B', 'Agenda', 'noticias-b', 'Una línea de tiempo: la fecha a la izquierda y la noticia a la derecha. Las actividades llevan la fecha en guinda lleno, las noticias en contorno.',
             'La columna de fechas mide 64 px y el texto toma el resto.',
             'Sin imágenes. Funciona mejor cuando hay actividades con fecha.'],
         ]],
        ['id' => 'contacto', 'nombre' => 'Contacto',
         'hoy' => 'Una lista de seis renglones: dirección, horarios, WhatsApp, Facebook, correo y responsable. Lo que falta dice «Por confirmar».',
         'propuestas' => [
            ['A', 'Botones grandes', 'contacto-a', 'Lo que se puede TOCAR va primero y en grande (WhatsApp en dorado, Facebook, correo); lo que se lee (dirección, horarios, responsable) va después, con un botón «Cómo llegar» que abre el mapa del teléfono.',
             'Botones de 76 px, uno debajo de otro. «Cómo llegar» abre Google Maps con la dirección. Cada red social que se sume (Instagram, TikTok…) es un botón más: la rejilla se reparte sola.',
             '«Cómo llegar» solo sale cuando hay dirección en «Datos de la Casa», y es un texto nuevo.'],
            ['B', 'Tarjeta', 'contacto-b', 'Los datos en una tarjeta guinda, como un boleto con su línea punteada: se puede guardar una captura y enseñarla.',
             'La tarjeta a lo ancho; los botones de WhatsApp y del mapa al pie.',
             'Mucho guinda junto: conviene que la sección de antes y la de después sean claras.'],
         ]],
        ['id' => 'escuchanos', 'nombre' => 'Queremos escucharte',
         'hoy' => 'El titular a la izquierda y el formulario a la derecha (en el teléfono, debajo): cinco campos seguidos, el tema en un desplegable y la casilla del aviso.',
         'propuestas' => [
            ['A', 'En tres pasos', 'escuchanos-a', 'El formulario en tres pantallas cortas: tus datos → qué necesitas → revisa y envía. Los temas son botones con ícono en vez de un desplegable, y antes de enviar se ve un resumen.',
             'Cada paso cabe en una pantalla, sin teclado tapando el botón. Al final, el resumen evita enviar algo a medias.',
             'Un toque más para enviar. «Siguiente», «Atrás» y los nombres de los pasos son textos nuevos.'],
            ['B', 'Una hoja, con los temas a la vista', 'escuchanos-b', 'Todo en una sola hoja, pero más fácil: los temas como botones, nombre y teléfono lado a lado en pantallas anchas, campos más altos, y a la izquierda la otra vía: «¿Prefieres hablar?» con el botón de WhatsApp.',
             'Una sola columna, campos de 52 px de alto; el botón de enviar a todo el ancho.',
             'Es largo en el teléfono (como hoy). «¿Prefieres hablar?» es un texto nuevo.'],
         ]],
        ['id' => 'pie', 'nombre' => 'El pie',
         'hoy' => 'Tres renglones sobre guinda: la firma, la aclaración y el aviso de privacidad.',
         'propuestas' => [
            ['A', 'Pie completo', 'pie-a', 'Rematado con la tira de papel picado. El nombre en grande, las secciones, las formas de contacto que ya estén llenas, la aclaración y «Arriba» para volver al principio sin deslizar todo.',
             'El nombre a lo ancho y, debajo, secciones y contacto en dos columnas para que el pie no se haga largo; enlaces de 40 px de alto.',
             '«Secciones» y «Arriba» son textos nuevos.'],
         ]],
    ];

    // La propuesta completa: la A de cada sección, en el orden de la portada.
    $paginaCompleta = ['barra-a', 'portada-a', 'carrusel-a', 'somos-a', 'atencion-a', 'comunidades-a', 'noticias-a', 'contacto-a', 'escuchanos-a', 'pie-a', 'barra-a-pestanas'];
@endphp
<body class="lab" data-vista="telefono" data-letras="plaza" data-tema="claro" data-marcas="si">
<a class="lab-salto" href="#lab-completa">Ir a las propuestas</a>

{{-- ═══════════════════════ LA PORTADA DEL LABORATORIO ═══════════════════════ --}}
<header class="lab-cabecera">
  <div class="lab-ancho">
    <p class="lab-cintillo">Laboratorio de diseño · solo con sesión del panel · el sitio no cambia</p>
    <h1 class="lab-cabecera__titulo">Otra cara para la misma Casa</h1>
    <p class="lab-cabecera__entrada">La portada con otra organización y otras letras. <strong>Los colores son exactamente los de hoy</strong> y los textos son los de verdad: los que están publicados en el panel. Abajo está primero la propuesta completa y después cada sección con sus alternativas.</p>
    <ol class="lab-pasos">
      <li><b>Elige la vista</b> en la barra de abajo: <em>Teléfono</em> (como llega casi todo el mundo, desde WhatsApp o Facebook), <em>Tableta</em> o <em>Escritorio</em>. Cada propuesta se acomoda a ese ancho.</li>
      <li><b>Elige las letras:</b> <em>Plaza</em>, <em>Cartel</em> u <em>Hoy</em> (las del sitio actual). Cambian en todas las propuestas a la vez, para decidir letras y forma por separado.</li>
      <li><b>Para decidir basta con la letra</b> de cada sección: «Portada B, Atención A, Contacto A, letras Plaza».</li>
    </ol>
    <p class="lab-leyenda"><span class="lab-nuevo">Así se marca</span> un texto que hoy no existe en el panel: si se adopta esa propuesta, se vuelve editable como los demás. Se puede apagar la marca en la barra.</p>
    {{-- → /experimentar-diseno/muestra (lo elegido, a todo el ancho) --}}
    <p class="lab-cabecera__muestra"><a class="lab-boton" href="{{ route('sitio.laboratorio.muestra') }}">Ver la muestra con lo elegido →</a> <span>Letras Plaza · Barra B · Portada A con «Contáctanos» · Carrusel B · el resto A</span></p>
  </div>
</header>

{{-- ═══════════════════════ LA BARRA DEL LABORATORIO ═══════════════════════ --}}
<div class="lab-herramientas" role="toolbar" aria-label="Cómo ver las propuestas">
  <div class="lab-herramientas__fila">
    <div class="lab-grupo" role="group" aria-label="Vista">
      <span class="lab-grupo__nombre">Vista</span>
      <button type="button" data-lab-vista="telefono" aria-pressed="true">Teléfono <small>375</small></button>
      <button type="button" data-lab-vista="tableta" aria-pressed="false">Tableta <small>768</small></button>
      <button type="button" data-lab-vista="escritorio" aria-pressed="false">Escritorio</button>
    </div>
    <div class="lab-grupo" role="group" aria-label="Letras">
      <span class="lab-grupo__nombre">Letras</span>
      <button type="button" class="lab-muestra lab-muestra--plaza" data-lab-letras="plaza" aria-pressed="true">Plaza</button>
      <button type="button" class="lab-muestra lab-muestra--cartel" data-lab-letras="cartel" aria-pressed="false">Cartel</button>
      <button type="button" class="lab-muestra lab-muestra--hoy" data-lab-letras="hoy" aria-pressed="false">Hoy</button>
    </div>
    <div class="lab-grupo" role="group" aria-label="Tema">
      <span class="lab-grupo__nombre">Tema</span>
      <button type="button" data-lab-tema="claro" aria-pressed="true">Claro</button>
      <button type="button" data-lab-tema="oscuro" aria-pressed="false">Oscuro</button>
    </div>
    <div class="lab-grupo" role="group" aria-label="Textos nuevos">
      <button type="button" data-lab-marcas aria-pressed="true">Marcar textos nuevos</button>
    </div>
  </div>
  <nav class="lab-indice" aria-label="Secciones del laboratorio">
    <a href="#lab-completa">Completa</a>
    @foreach ($secciones as $seccion)
      <a href="#lab-{{ $seccion['id'] }}">{{ $seccion['nombre'] }} <small>{{ count($seccion['propuestas']) }}</small></a>
    @endforeach
  </nav>
</div>

<main class="lab-cuerpo">

  {{-- ═══════════════ 1 · LA PROPUESTA COMPLETA (todas las A) ═══════════════ --}}
  <section class="lab-seccion lab-seccion--completa" id="lab-completa" aria-labelledby="lab-completa-titulo">
    <div class="lab-ancho">
      <header class="lab-seccion__cabeza">
        <p class="lab-seccion__numero">00</p>
        <div>
          <h2 class="lab-seccion__nombre" id="lab-completa-titulo">La propuesta completa</h2>
          <p class="lab-seccion__hoy">La portada entera con la <b>A</b> de cada sección, en el mismo orden de hoy (el carrusel después de la portada y «Queremos escucharte» al final, como se pidió). Así se ve el conjunto; abajo, cada sección con sus otras propuestas.</p>
          <p class="lab-seccion__hoy">En <em>Teléfono</em>, la barra de arriba y las pestañas de abajo se quedan fijas al deslizar, como en el teléfono de verdad. Los botones funcionan: tocar una localidad o un tema lleva al formulario y lo deja lleno.</p>
        </div>
      </header>
    </div>
    <div class="lab-escenario">
      <div class="lab-marco lab-marco--pagina" data-lab-marco>
        <div class="cp">
          @foreach ($paginaCompleta as $parcial)
            @include('sitio::laboratorio.'.$parcial)
          @endforeach
        </div>
      </div>
    </div>
  </section>

  {{-- ═══════════════ 2 · SECCIÓN POR SECCIÓN ═══════════════ --}}
  @foreach ($secciones as $s => $seccion)
    <section class="lab-seccion" id="lab-{{ $seccion['id'] }}" aria-labelledby="lab-{{ $seccion['id'] }}-titulo">
      <div class="lab-ancho">
        <header class="lab-seccion__cabeza">
          <p class="lab-seccion__numero">{{ sprintf('%02d', $s + 1) }}</p>
          <div>
            <h2 class="lab-seccion__nombre" id="lab-{{ $seccion['id'] }}-titulo">{{ $seccion['nombre'] }}</h2>
            <p class="lab-seccion__hoy"><b>Hoy:</b> {{ $seccion['hoy'] }}</p>
          </div>
        </header>
      </div>

      @foreach ($seccion['propuestas'] as $propuesta)
        @php
            // El séptimo dato (lo que va debajo, solo en la barra) es opcional.
            [$letra, $nombre, $parcial, $resuelve, $telefono, $cuidado, $despues] = $propuesta + [6 => []];
        @endphp
        <article class="lab-propuesta" id="lab-{{ $seccion['id'] }}-{{ strtolower($letra) }}">
          <div class="lab-ficha">
            <p class="lab-ficha__letra" aria-hidden="true">{{ $letra }}</p>
            <div>
              <h3 class="lab-ficha__nombre"><span class="solo-lector">{{ $seccion['nombre'] }}, propuesta {{ $letra }}: </span>{{ $nombre }}</h3>
              <p>{{ $resuelve }}</p>
              <dl class="lab-ficha__notas">
                <div><dt>En el teléfono</dt><dd>{{ $telefono }}</dd></div>
                <div><dt>Cuidado</dt><dd>{{ $cuidado }}</dd></div>
              </dl>
            </div>
          </div>
          <div class="lab-escenario">
            <div class="lab-marco" data-lab-marco>
              <div class="cp">
                @include('sitio::laboratorio.'.$parcial)
                @foreach ($despues as $extra)
                  @include('sitio::laboratorio.'.$extra)
                @endforeach
              </div>
            </div>
          </div>
        </article>
      @endforeach
    </section>
  @endforeach

  <footer class="lab-final">
    <div class="lab-ancho">
      <p><b>¿Y ahora?</b> Di qué letra eliges para cada sección (y qué letras). Se pasa a la portada de verdad con los textos nuevos ya en el panel; este laboratorio se puede borrar después sin que el sitio se entere.</p>
    </div>
  </footer>
</main>

{{-- El aviso que sale al tocar algo que en el laboratorio no va a ningún lado. --}}
{{-- El visor del carrusel B (zona central): uno para todos los marcos. --}}
<div class="cp">@include('sitio::laboratorio.visor')</div>

<div class="lab-toast" role="status" aria-live="polite" data-lab-toast hidden></div>

<script src="{{ module_asset('casadelpueblo', 'js/laboratorio.js') }}" defer></script>
</body>
</html>
