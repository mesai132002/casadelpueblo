@extends('sitio::layouts.app')

{{--
    LA PORTADA: el sitio entero en una página, con el DISEÑO NUEVO elegido en
    el laboratorio (/experimentar-diseno/muestra, revisado en noviembre 2026):

      Letras Plaza · Barra B (partials/barra) · Portada A con un solo botón,
      «Contáctanos» (en pantallas anchas abre una conversación; en el
      teléfono baja a Contacto) · Carrusel B, historias (partials/carrusel) ·
      Quiénes somos A · Atención ciudadana A · Gestión comunitaria A (tocar
      una localidad la escribe en el formulario) · Noticias A con «Hoy» en el
      teléfono · Contacto A · Queremos escucharte A en tres pasos
      (partials/formulario) · Pie A (partials/pie).

    QUIÉN CAMBIA QUÉ EN EL PANEL
      · Todo texto marcado con @@ms…  → superadmin, «Contenido del sitio». El
        titular grande y las palabras clave se declaran a mano
        (Cms\ContentSchema::camposDeLaPortada): aquí se parten.
      · Localidades y datos de Contacto → admin, «Datos de la Casa».
      · Noticias y actividades → admin, «Noticias y actividades».
      · Imágenes del carrusel → admin, «Carrusel».

    ANCLAS (no editables, son la estructura): #inicio · #quienes-somos ·
    #atencion-ciudadana · #gestion-comunitaria · #noticias · #contacto ·
    #escuchanos (el formulario; #solicitud también lleva a él).

    Datos: SitioController::inicio() y View\DatosDelSitio ($menu, $whatsapp,
    $contacto, $redes, $hoy…). JS: casadelpueblo.js.
--}}

@section('contenido')
@php
    // EL TITULAR GRANDE, con su última palabra aparte (la que va subrayada).
    // De fábrica, lo mismo que Cms\ContentSchema::camposDeLaPortada().
    $titular = trim(html_entity_decode(strip_tags(microsite_plain('inicio.hero.titulo', 'Aquí tu voz cuenta.')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $palabrasDelTitular = preg_split('/\s+/u', $titular) ?: [];
    $titularFinal = (string) array_pop($palabrasDelTitular);
    $titularInicio = implode(' ', $palabrasDelTitular);

    // «Escucha · Orientación · Comunidad · Gestión» → cuatro piezas.
    $palabrasClave = array_values(array_filter(array_map('trim', preg_split('/[·•|]/u', strip_tags(microsite_plain('inicio.hero.palabras', 'Escucha · Orientación · Comunidad · Gestión'))) ?: [])));

    $externo = 'target="_blank" rel="noopener noreferrer"';
@endphp

  {{-- ================================================================
       PORTADA (#inicio) · «Contáctanos» y, en pantallas anchas, la conversación
       ================================================================ --}}
  <section class="cp-portada" id="inicio">
    <div class="cp-picado" aria-hidden="true"></div>
    <div class="cp-envoltura cp-portada__rejilla">
      <div class="cp-portada__texto">
        <p class="cp-portada__lugar">@include('sitio::partials.icono', ['i' => 'pin']){!! microsite_text('general.marca.lugar') !!}</p>
        <h1 class="cp-portada__titulo" data-ms-field="inicio.hero.titulo">{{ $titularInicio }} <span class="cp-subraya">{{ $titularFinal }}</span></h1>
        <p class="cp-portada__entrada" data-ms-field="inicio.hero.texto">@msText('inicio.hero.texto', 'La Casa del Pueblo en Paso de Ovejas, Veracruz: un espacio abierto para escuchar a las familias, recibir propuestas, brindar orientación y acompañar las necesidades de nuestras comunidades.', ['group' => 'Portada · Inicio', 'label' => 'Texto debajo del titular'])</p>
        <div class="cp-portada__acciones">
          {{-- → #contacto. Con JS y pantalla ancha (≥ 700 px) abre la conversación de abajo. --}}
          <a class="cp-boton cp-boton--oro cp-boton--grande" href="#contacto" data-cp-contactanos="cp-charla" aria-haspopup="dialog">@include('sitio::partials.icono', ['i' => 'mensaje'])<span data-ms-field="inicio.hero.boton_contacto">@msPlain('inicio.hero.boton_contacto', 'Contáctanos', ['group' => 'Portada · Inicio', 'label' => 'Botón dorado · abre la conversación (en el teléfono, baja a Contacto)'])</span></a>
        </div>
      </div>
      <figure class="cp-cita">
        <blockquote data-ms-field="inicio.hero.cita">@msText('inicio.hero.cita', '“Paso de Ovejas tiene historia, identidad, trabajo y mucho futuro.”', ['group' => 'Portada · Inicio', 'label' => 'Cita de la burbuja dorada'])</blockquote>
        <figcaption data-ms-field="inicio.hero.cita_firma">@msText('inicio.hero.cita_firma', 'La Casa del Pueblo', ['group' => 'Portada · Inicio', 'label' => 'Quién firma la cita'])</figcaption>
      </figure>
    </div>
    @if ($palabrasClave !== [])
      <ul class="cp-envoltura cp-portada__palabras" data-ms-field="inicio.hero.palabras">
        @foreach ($palabrasClave as $palabra)
          <li>{{ $palabra }}</li>
        @endforeach
      </ul>
    @endif

    {{-- LA CONVERSACIÓN de «Contáctanos» (solo pantallas anchas): una ventana
         abajo a la derecha (popover nativo: la X, Esc o un clic fuera la
         cierran). Sus respuestas llevan al formulario con el tema ya elegido,
         a #escuchanos, a #contacto o a WhatsApp. `hidden` hasta que el guion
         sabe que el navegador entiende «popover» (casadelpueblo.js §6). --}}
    <div class="cp-charla" id="cp-charla" popover role="dialog" aria-labelledby="cp-charla-titulo" hidden>
      <div class="cp-charla__cabeza">
        <span class="cp-marca__sello">@include('sitio::partials.icono', ['i' => 'casa'])</span>
        <span id="cp-charla-titulo"><b>{!! microsite_text('general.marca.nombre') !!}</b><small>{!! microsite_text('general.marca.lugar') !!}</small></span>
        <button type="button" class="cp-charla__cerrar" popovertarget="cp-charla" popovertargetaction="hide" aria-label="Cerrar">@include('sitio::partials.icono', ['i' => 'cerrar'])</button>
      </div>
      <div class="cp-charla__cuerpo">
        <p class="cp-globo cp-globo--cita">{!! microsite_text('inicio.hero.cita') !!}</p>
        <p class="cp-globo" data-ms-field="inicio.charla.pregunta">@msText('inicio.charla.pregunta', '¿En qué te podemos ayudar?', ['group' => 'Portada · Conversación de «Contáctanos»', 'label' => 'Pregunta'])</p>
        <div class="cp-charla__respuestas">
          {{-- → el formulario, paso 2, con el tema ya elegido (debe ser uno de Solicitud::TEMAS) --}}
          <a class="cp-globo cp-globo--sale" href="#escuchanos" data-cp-al-formulario data-tema="Orientación social"><span data-ms-field="inicio.charla.orientacion">@msPlain('inicio.charla.orientacion', 'Necesito orientación', ['group' => 'Portada · Conversación de «Contáctanos»', 'label' => 'Respuesta 1 · elige el tema «Orientación social»'])</span></a>
          <a class="cp-globo cp-globo--sale" href="#escuchanos" data-cp-al-formulario data-tema="Participación vecinal"><span data-ms-field="inicio.charla.propuesta">@msPlain('inicio.charla.propuesta', 'Tengo una propuesta', ['group' => 'Portada · Conversación de «Contáctanos»', 'label' => 'Respuesta 2 · elige el tema «Participación vecinal»'])</span></a>
          {{-- → #escuchanos · → #contacto --}}
          <a class="cp-globo cp-globo--sale cp-globo--contorno" href="#escuchanos"><span data-ms-field="inicio.hero.boton_solicitud">@msText('inicio.hero.boton_solicitud', 'Comparte tu solicitud', ['group' => 'Portada · Conversación de «Contáctanos»', 'label' => 'Respuesta 3 · lleva al formulario'])</span></a>
          <a class="cp-globo cp-globo--sale cp-globo--contorno" href="#contacto"><span data-ms-field="inicio.hero.boton_ubicacion">@msText('inicio.hero.boton_ubicacion', 'Conoce nuestra ubicación', ['group' => 'Portada · Conversación de «Contáctanos»', 'label' => 'Respuesta 4 · lleva a Contacto'])</span></a>
        </div>
      </div>
      {{-- → WhatsApp (Datos de la Casa) o, sin número, el formulario --}}
      <a class="cp-boton cp-boton--oro cp-charla__pie" href="{{ $whatsappOFormulario }}" @if ($whatsapp !== '') {!! $externo !!} @endif>@include('sitio::partials.icono', ['i' => 'mensaje'])<span data-ms-field="inicio.hero.boton_whatsapp">@msText('inicio.hero.boton_whatsapp', 'Contáctanos por WhatsApp', ['group' => 'Portada · Conversación de «Contáctanos»', 'label' => 'Botón de WhatsApp (aquí, en el menú y junto al formulario)'])</span></a>
    </div>
  </section>

  @include('sitio::partials.carrusel', ['diapositivas' => $diapositivas])

  {{-- ================================================================
       QUIÉNES SOMOS (#quienes-somos) · editorial con sello
       ================================================================ --}}
  <section class="cp-seccion cp-somos" id="quienes-somos">
    <div class="cp-envoltura cp-somos__rejilla">
      <div class="cp-somos__cabeza">
        <p class="cp-antetitulo">{{ microsite_plain('general.menu.quienes') }}</p>
        <h2 class="cp-titulo" data-ms-field="inicio.somos.titulo">@msText('inicio.somos.titulo', 'Un espacio abierto para nuestra gente.', ['group' => 'Portada · Quiénes somos', 'label' => 'Titular'])</h2>
      </div>
      <div class="cp-somos__cuerpo">
        <p class="cp-somos__destacado" data-ms-field="inicio.somos.parrafo1">@msText('inicio.somos.parrafo1', 'Somos un espacio de encuentro y participación ciudadana en Paso de Ovejas, donde las personas pueden compartir inquietudes, expresar propuestas y recibir orientación.', ['group' => 'Portada · Quiénes somos', 'label' => 'Párrafo 1 (grande)'])</p>
        <div class="cp-somos__columnas">
          <p data-ms-field="inicio.somos.parrafo2">@msText('inicio.somos.parrafo2', 'Queremos mantener una relación cercana con las familias y las comunidades, construyendo canales de comunicación que permitan conocer sus necesidades.', ['group' => 'Portada · Quiénes somos', 'label' => 'Párrafo 2 (columna izquierda)'])</p>
          <p data-ms-field="inicio.somos.parrafo3">@msText('inicio.somos.parrafo3', 'Desde la cabecera municipal hasta nuestras localidades y comunidades rurales, queremos construir una relación basada en el diálogo, la participación y el compromiso con nuestra gente.', ['group' => 'Portada · Quiénes somos', 'label' => 'Párrafo 3 (columna derecha)'])</p>
        </div>
        <aside class="cp-sello">
          @include('sitio::partials.icono', ['i' => 'escudo'])
          <p data-ms-field="inicio.somos.transparencia">@msText('inicio.somos.transparencia', '<strong>Transparencia:</strong> La Casa del Pueblo no es una oficina del Ayuntamiento ni otorga trámites o apoyos oficiales por sí misma.', ['group' => 'Portada · Quiénes somos', 'label' => 'Transparencia (qué es y qué no es la Casa)'])</p>
        </aside>
      </div>
    </div>
  </section>

  {{-- ================================================================
       ATENCIÓN CIUDADANA (#atencion-ciudadana) · mosaico con íconos
       Seis tarjetas, dos columnas en el teléfono y tres en pantallas anchas.
       No son botones. El ícono va por posición (en el orden de Solicitud::TEMAS).
       ================================================================ --}}
  <section class="cp-seccion cp-seccion--sec cp-atencion" id="atencion-ciudadana">
    <div class="cp-envoltura">
      <p class="cp-antetitulo">{{ microsite_plain('general.menu.atencion') }}</p>
      <h2 class="cp-titulo" data-ms-field="inicio.atencion.titulo">@msText('inicio.atencion.titulo', '¿Cómo podemos orientarte?', ['group' => 'Portada · Atención ciudadana', 'label' => 'Titular'])</h2>
      <p class="cp-entrada" data-ms-field="inicio.atencion.entrada">@msText('inicio.atencion.entrada', 'Escuchamos, orientamos y damos seguimiento a lo que nos plantean las familias.', ['group' => 'Portada · Atención ciudadana', 'label' => 'Entrada'])</p>
      <ul class="cp-atencion__rejilla">
        <li class="cp-servicio">
          <span class="cp-servicio__icono">@include('sitio::partials.icono', ['i' => 'charla'])</span><span class="cp-servicio__num" aria-hidden="true">01</span>
          <h3 data-ms-field="inicio.atencion.t1_titulo">@msText('inicio.atencion.t1_titulo', 'Atención ciudadana', ['group' => 'Portada · Atención ciudadana', 'label' => 'Tarjeta 1 · título'])</h3>
          <p data-ms-field="inicio.atencion.t1_texto">@msText('inicio.atencion.t1_texto', 'Escuchamos tus inquietudes y recibimos solicitudes.', ['group' => 'Portada · Atención ciudadana', 'label' => 'Tarjeta 1 · texto'])</p>
        </li>
        <li class="cp-servicio">
          <span class="cp-servicio__icono">@include('sitio::partials.icono', ['i' => 'brote'])</span><span class="cp-servicio__num" aria-hidden="true">02</span>
          <h3 data-ms-field="inicio.atencion.t2_titulo">@msText('inicio.atencion.t2_titulo', 'Campo y comunidades', ['group' => 'Portada · Atención ciudadana', 'label' => 'Tarjeta 2 · título'])</h3>
          <p data-ms-field="inicio.atencion.t2_texto">@msText('inicio.atencion.t2_texto', 'Conocemos las necesidades del sector rural.', ['group' => 'Portada · Atención ciudadana', 'label' => 'Tarjeta 2 · texto'])</p>
        </li>
        <li class="cp-servicio">
          <span class="cp-servicio__icono">@include('sitio::partials.icono', ['i' => 'brujula'])</span><span class="cp-servicio__num" aria-hidden="true">03</span>
          <h3 data-ms-field="inicio.atencion.t3_titulo">@msText('inicio.atencion.t3_titulo', 'Orientación social', ['group' => 'Portada · Atención ciudadana', 'label' => 'Tarjeta 3 · título'])</h3>
          <p data-ms-field="inicio.atencion.t3_texto">@msText('inicio.atencion.t3_texto', 'Información y orientación sobre programas y servicios.', ['group' => 'Portada · Atención ciudadana', 'label' => 'Tarjeta 3 · texto'])</p>
        </li>
        <li class="cp-servicio">
          <span class="cp-servicio__icono">@include('sitio::partials.icono', ['i' => 'vecinos'])</span><span class="cp-servicio__num" aria-hidden="true">04</span>
          <h3 data-ms-field="inicio.atencion.t4_titulo">@msText('inicio.atencion.t4_titulo', 'Participación vecinal', ['group' => 'Portada · Atención ciudadana', 'label' => 'Tarjeta 4 · título'])</h3>
          <p data-ms-field="inicio.atencion.t4_texto">@msText('inicio.atencion.t4_texto', 'Propuestas, reuniones y organización comunitaria.', ['group' => 'Portada · Atención ciudadana', 'label' => 'Tarjeta 4 · texto'])</p>
        </li>
        <li class="cp-servicio">
          <span class="cp-servicio__icono">@include('sitio::partials.icono', ['i' => 'estrella'])</span><span class="cp-servicio__num" aria-hidden="true">05</span>
          <h3 data-ms-field="inicio.atencion.t5_titulo">@msText('inicio.atencion.t5_titulo', 'Juventud y oportunidades', ['group' => 'Portada · Atención ciudadana', 'label' => 'Tarjeta 5 · título'])</h3>
          <p data-ms-field="inicio.atencion.t5_texto">@msText('inicio.atencion.t5_texto', 'Espacios de participación e iniciativas juveniles.', ['group' => 'Portada · Atención ciudadana', 'label' => 'Tarjeta 5 · texto'])</p>
        </li>
        <li class="cp-servicio">
          <span class="cp-servicio__icono">@include('sitio::partials.icono', ['i' => 'familia'])</span><span class="cp-servicio__num" aria-hidden="true">06</span>
          <h3 data-ms-field="inicio.atencion.t6_titulo">@msText('inicio.atencion.t6_titulo', 'Mujeres y familias', ['group' => 'Portada · Atención ciudadana', 'label' => 'Tarjeta 6 · título'])</h3>
          <p data-ms-field="inicio.atencion.t6_texto">@msText('inicio.atencion.t6_texto', 'Escucha, información y acompañamiento comunitario.', ['group' => 'Portada · Atención ciudadana', 'label' => 'Tarjeta 6 · texto'])</p>
        </li>
      </ul>
      <p class="cp-nota">@include('sitio::partials.icono', ['i' => 'info'])<span data-ms-field="inicio.atencion.nota">@msText('inicio.atencion.nota', 'Estos rubros son de orientación. No constituyen una promesa de entrega de apoyos ni de prestación de servicios no confirmados. Sobre programas y apoyos, informamos los requisitos oficiales y la instancia que tiene las facultades para otorgarlos.', ['group' => 'Portada · Atención ciudadana', 'label' => 'Nota al pie (aclaración sobre apoyos)'])</span></p>
    </div>
  </section>

  {{-- ================================================================
       GESTIÓN COMUNITARIA (#gestion-comunitaria) · letrero
       Las localidades (panel → Datos de la Casa → Localidades), numeradas; la
       cabecera en guinda. Tocar una → el formulario con la localidad escrita
       (sin JS, solo baja al formulario).
       ================================================================ --}}
  <section class="cp-seccion cp-comunidades" id="gestion-comunitaria">
    <div class="cp-envoltura">
      <p class="cp-antetitulo">{{ microsite_plain('general.menu.gestion') }}</p>
      <h2 class="cp-titulo" data-ms-field="inicio.gestion.titulo">@msText('inicio.gestion.titulo', 'Paso de Ovejas se construye entre todas y todos.', ['group' => 'Portada · Gestión comunitaria', 'label' => 'Titular'])</h2>
      <p class="cp-entrada" data-ms-field="inicio.gestion.texto">@msText('inicio.gestion.texto', 'Cada comunidad tiene sus propias necesidades, historias y propuestas. Queremos conocerlas y abrir espacios para que sus habitantes participen.', ['group' => 'Portada · Gestión comunitaria', 'label' => 'Texto'])</p>
      <p class="cp-ayuda">@include('sitio::partials.icono', ['i' => 'pin'])<span data-ms-field="inicio.gestion.ayuda">@msText('inicio.gestion.ayuda', 'Toca tu comunidad para escribirnos desde ahí.', ['group' => 'Portada · Gestión comunitaria', 'label' => 'Ayuda encima de las localidades'])</span></p>
      <ol class="cp-letrero" aria-label="@msPlain('inicio.gestion.localidades_etiqueta', 'Localidades', ['group' => 'Portada · Gestión comunitaria', 'label' => 'Nombre de la lista para lectores de pantalla'])" data-ms-field="datos.localidades">
        @foreach ($localidades as $localidad)
          <li>
            {{-- → #escuchanos, con la localidad ya escrita en el paso 1 --}}
            <a href="#escuchanos" @class(['cp-letrero__fila', 'cp-letrero__fila--cabecera' => str_contains(mb_strtolower($localidad), 'cabecera')]) data-cp-al-formulario data-localidad="{{ $localidad }}">
              <span class="cp-letrero__num" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span>
              <span class="cp-letrero__nombre">{{ $localidad }}</span>
              @include('sitio::partials.icono', ['i' => 'flecha'])
            </a>
          </li>
        @endforeach
      </ol>
      <p class="cp-nota">@include('sitio::partials.icono', ['i' => 'info'])<span data-ms-field="inicio.gestion.nota">@msText('inicio.gestion.nota', 'Lista preliminar, por confirmar con el catálogo municipal de localidades.', ['group' => 'Portada · Gestión comunitaria', 'label' => 'Nota debajo de las localidades'])</span></p>
    </div>
  </section>

  {{-- ================================================================
       NOTICIAS Y ACTIVIDADES (#noticias) · destacada y lista, con «Hoy»
       La más reciente en grande con su portada; las demás en renglones con la
       fecha como hoja de calendario. EN EL TELÉFONO la lista se quita y sale
       el anuncio «Hoy» (partials/hoy); si hay algo hoy, también se quita la
       destacada (sería la misma). Cada una → /noticias/{slug}.
       ================================================================ --}}
  <section @class(['cp-seccion', 'cp-seccion--sec', 'cp-noticias', 'cp-noticias--hay-hoy' => $hoy->isNotEmpty()]) id="noticias">
    <div class="cp-envoltura">
      <div class="cp-noticias__cabeza">
        <div>
          <p class="cp-antetitulo">{{ microsite_plain('general.menu.noticias') }}</p>
          <h2 class="cp-titulo" data-ms-field="inicio.noticias.titulo">@msText('inicio.noticias.titulo', 'Noticias y actividades', ['group' => 'Portada · Noticias y actividades', 'label' => 'Titular'])</h2>
          <p class="cp-entrada" data-ms-field="inicio.noticias.entrada">@msText('inicio.noticias.entrada', 'Encuentros comunitarios, jornadas informativas, reuniones vecinales y seguimiento de gestiones.', ['group' => 'Portada · Noticias y actividades', 'label' => 'Entrada'])</p>
        </div>
        @if ($noticias->isNotEmpty())
          {{-- → /noticias (el listado completo) --}}
          <a class="cp-enlace-flecha" href="{{ route('noticias.index') }}"><span>@msPlain('inicio.noticias.ver_todas', 'Ver todas las noticias y actividades', ['group' => 'Portada · Noticias y actividades', 'label' => 'Enlace al listado completo (la flecha la pone el diseño)'])</span>@include('sitio::partials.icono', ['i' => 'flecha'])</a>
        @endif
      </div>

      @include('sitio::partials.hoy')

      @if ($noticias->isEmpty())
        <p class="cp-vacio">@include('sitio::partials.icono', ['i' => 'calendario'])<span data-ms-field="inicio.noticias.vacio">@msText('inicio.noticias.vacio', 'Muy pronto publicaremos aquí los próximos encuentros, jornadas y avances.', ['group' => 'Portada · Noticias y actividades', 'label' => 'Aviso cuando todavía no hay ninguna publicada'])</span></p>
      @else
        @php
            $primera = $noticias->first();
        @endphp
        <div class="cp-noticias__rejilla">
          {{-- → /noticias/{slug} --}}
          <a class="cp-destacada" href="{{ route('noticias.show', $primera->slug) }}">
            <span class="cp-destacada__imagen">
              @if ($primera->portada() !== '')
                <img src="{{ $primera->portada() }}" alt="" loading="lazy" decoding="async">
              @else
                <span class="cp-hueco">@include('sitio::partials.icono', ['i' => 'periodico'])</span>
              @endif
            </span>
            <span class="cp-destacada__texto">
              <span class="cp-etiqueta">{{ $primera->tipoLegible() }}</span>
              <span class="cp-destacada__titulo">{{ $primera->titulo }}</span>
              @if ($primera->esActividad() || filled($primera->lugar))
                <span class="cp-meta">
                  @if ($primera->esActividad())
                    <span>@include('sitio::partials.icono', ['i' => 'calendario']){{ $primera->fecha_actividad->locale('es')->translatedFormat('l j \d\e F · H:i') }}</span>
                  @endif
                  @if (filled($primera->lugar))
                    <span>@include('sitio::partials.icono', ['i' => 'pin']){{ $primera->lugar }}</span>
                  @endif
                </span>
              @endif
              <span class="cp-destacada__resumen">{{ $primera->resumen }}</span>
            </span>
          </a>

          @if ($noticias->count() > 1)
            <ul class="cp-noticias__lista">
              @foreach ($noticias->slice(1) as $noticia)
                @php
                    $fecha = $fechaDe($noticia);
                @endphp
                <li>
                  {{-- → /noticias/{slug} --}}
                  <a class="cp-fila-noticia" href="{{ route('noticias.show', $noticia->slug) }}">
                    <span @class(['cp-fecha', 'cp-fecha--noticia' => ! $noticia->esActividad()])><b>{{ $fecha?->format('j') }}</b><small>{{ $mesCorto($fecha) }}</small></span>
                    <span class="cp-fila-noticia__texto">
                      <span class="cp-etiqueta">{{ $noticia->tipoLegible() }}</span>
                      <span class="cp-fila-noticia__titulo">{{ $noticia->titulo }}</span>
                      @if (filled($noticia->lugar))
                        <span class="cp-meta"><span>@include('sitio::partials.icono', ['i' => 'pin']){{ $noticia->lugar }}</span></span>
                      @endif
                    </span>
                  </a>
                </li>
              @endforeach
            </ul>
          @endif
        </div>
      @endif
    </div>
  </section>

  {{-- ================================================================
       CONTACTO (#contacto) · botones grandes
       Primero lo que se toca (WhatsApp, las redes, el correo), después lo que
       se lee (dirección, horarios, responsable) con «Cómo llegar» → Google
       Maps. Los datos: panel → Datos de la Casa; vacío = «Por confirmar» (y
       el botón queda sin enlace).
       ================================================================ --}}
  @php
      $acciones = [[
          'campo' => 'datos.contacto.whatsapp_numero', 'rotulo' => $rotulosDeContacto['whatsapp'] ?? 'WhatsApp',
          'icono' => 'mensaje', 'url' => $whatsapp, 'valor' => $contacto['whatsapp'], 'clase' => 'cp-accion--oro',
      ]];
      foreach ($redes as $red) {
          if (($red['siempre'] ?? false) || $red['url'] !== '') {
              $acciones[] = ['campo' => 'datos.contacto.'.$red['clave'], 'rotulo' => $red['rotulo'], 'icono' => $red['icono'], 'url' => $red['url'], 'valor' => $red['valor'], 'clase' => ''];
          }
      }
      $acciones[] = [
          'campo' => 'datos.contacto.correo', 'rotulo' => $rotulosDeContacto['correo'] ?? 'Correo',
          'icono' => 'correo', 'url' => $contacto['correo'] !== '' ? 'mailto:'.$contacto['correo'] : '', 'valor' => $contacto['correo'], 'clase' => '',
      ];
  @endphp
  <section class="cp-seccion cp-contacto" id="contacto">
    <div class="cp-envoltura">
      <p class="cp-antetitulo">{{ microsite_plain('general.menu.contacto') }}</p>
      <h2 class="cp-titulo" data-ms-field="inicio.contacto.titulo">@msText('inicio.contacto.titulo', 'Estamos cerca de ti.', ['group' => 'Portada · Contacto', 'label' => 'Titular'])</h2>

      {{-- WhatsApp (dorado), las redes ($redes, View\DatosDelSitio) y el correo;
           la rejilla se reparte sola con más botones. Sin dato: sin enlace. --}}
      <div class="cp-contacto__acciones">
        @foreach ($acciones as $accion)
          @if ($accion['url'] !== '')
            <a class="cp-accion {{ $accion['clase'] }}" href="{{ $accion['url'] }}" data-ms-field="{{ $accion['campo'] }}" @if (! str_starts_with($accion['url'], 'mailto:')) {!! $externo !!} @endif>
          @else
            <div class="cp-accion cp-accion--sin-dato {{ $accion['clase'] }}" data-ms-field="{{ $accion['campo'] }}">
          @endif
              @include('sitio::partials.icono', ['i' => $accion['icono']])
              <span class="cp-accion__rotulo">{{ $accion['rotulo'] }}</span>
              <span class="cp-accion__valor">@if ($accion['valor'] !== ''){{ $accion['valor'] }}@else<span class="cp-por-confirmar">Por confirmar</span>@endif</span>
          @if ($accion['url'] !== '')
            </a>
          @else
            </div>
          @endif
        @endforeach
      </div>

      <div class="cp-lugar">
        <dl>
          @foreach (['direccion' => 'pin', 'horarios' => 'reloj', 'responsable' => 'persona'] as $clave => $icono)
            <div class="cp-dato">
              <dt>@include('sitio::partials.icono', ['i' => $icono]){{ $rotulosDeContacto[$clave] ?? ucfirst($clave) }}</dt>
              <dd data-ms-field="datos.contacto.{{ $clave }}">@if ($contacto[$clave] !== ''){{ $contacto[$clave] }}@else<span class="cp-por-confirmar">Por confirmar</span>@endif</dd>
            </div>
          @endforeach
        </dl>
        @if ($contacto['mapa'] !== '')
          {{-- → Google Maps con la dirección (fuera del sitio, otra pestaña) --}}
          <a class="cp-boton cp-boton--linea" href="{{ $contacto['mapa'] }}" {!! $externo !!}>@include('sitio::partials.icono', ['i' => 'mapa'])<span data-ms-field="inicio.contacto.como_llegar">@msPlain('inicio.contacto.como_llegar', 'Cómo llegar', ['group' => 'Portada · Contacto', 'label' => 'Botón «Cómo llegar» (sale cuando hay dirección; abre Google Maps)'])</span></a>
        @endif
      </div>
    </div>
  </section>

  @include('sitio::partials.formulario', ['temas' => $temas, 'localidades' => $localidades])
@endsection
