@extends('sitio::layouts.app')

{{--
    LA PORTADA: el sitio entero en una página, igual que el boceto
    (La Casa del Pueblo _ Paso de Ovejas.html), con dos cambios pedidos:

      1. el CARRUSEL de imágenes entre la portada y «Un espacio abierto para
         nuestra gente» (partials/carrusel; lo llena panel → Carrusel);
      2. el formulario «Queremos escucharte» pasa al FINAL de la página
         (#escuchanos), después de Contacto.

    QUIÉN CAMBIA QUÉ EN EL PANEL
      · Todo texto marcado con @@ms…  → superadmin, «Contenido del sitio».
      · Localidades y filas de Contacto → admin, «Datos de la Casa».
      · Noticias y actividades → admin, «Noticias y actividades».
      · Imágenes del carrusel → admin, «Carrusel».

    ANCLAS (no editables, son la estructura): #inicio · #quienes-somos ·
    #atencion-ciudadana · #gestion-comunitaria · #noticias · #contacto ·
    #escuchanos (el formulario; #solicitud también lleva a él).
--}}

@section('contenido')
@php
    // El botón verde de la portada: abre WhatsApp si ya hay número en «Datos
    // de la Casa»; mientras no, lleva al formulario, como en el boceto.
    $whatsapp = microsite_whatsapp();
@endphp
  <div class="hero" id="inicio">
    <div class="wrap">
      <div>
        <h1 data-ms-field="inicio.hero.titulo">@msText('inicio.hero.titulo', 'Aquí tu voz cuenta.', ['group' => 'Portada · Inicio', 'label' => 'Titular grande'])</h1>
        <p data-ms-field="inicio.hero.texto">@msText('inicio.hero.texto', 'La Casa del Pueblo en Paso de Ovejas, Veracruz: un espacio abierto para escuchar a las familias, recibir propuestas, brindar orientación y acompañar las necesidades de nuestras comunidades.', ['group' => 'Portada · Inicio', 'label' => 'Texto debajo del titular'])</p>
        <div class="btns">
          {{-- → WhatsApp (Datos de la Casa · WhatsApp) o, sin número, #escuchanos --}}
          <a class="btn p" id="wa-hero" href="{{ $whatsapp !== '' ? $whatsapp : '#escuchanos' }}"@if ($whatsapp !== '') target="_blank" rel="noopener noreferrer"@endif><span data-ms-field="inicio.hero.boton_whatsapp">@msText('inicio.hero.boton_whatsapp', 'Contáctanos por WhatsApp', ['group' => 'Portada · Inicio', 'label' => 'Botón 1 (dorado) · abre WhatsApp'])</span></a>
          {{-- → #escuchanos (el formulario, al final) --}}
          <a class="btn s" href="#escuchanos"><span data-ms-field="inicio.hero.boton_solicitud">@msText('inicio.hero.boton_solicitud', 'Comparte tu solicitud', ['group' => 'Portada · Inicio', 'label' => 'Botón 2 · lleva al formulario'])</span></a>
          {{-- → #contacto --}}
          <a class="btn s" href="#contacto"><span data-ms-field="inicio.hero.boton_ubicacion">@msText('inicio.hero.boton_ubicacion', 'Conoce nuestra ubicación', ['group' => 'Portada · Inicio', 'label' => 'Botón 3 · lleva a Contacto'])</span></a>
        </div>
        <p class="kw" data-ms-field="inicio.hero.palabras">@msText('inicio.hero.palabras', 'Escucha · Orientación · Comunidad · Gestión', ['group' => 'Portada · Inicio', 'label' => 'Palabras clave (debajo de los botones)'])</p>
      </div>
      <div class="bubble"><span class="burbuja__cita" data-ms-field="inicio.hero.cita">@msText('inicio.hero.cita', '“Paso de Ovejas tiene historia, identidad, trabajo y mucho futuro.”', ['group' => 'Portada · Inicio', 'label' => 'Cita de la burbuja dorada'])</span><span data-ms-field="inicio.hero.cita_firma">@msText('inicio.hero.cita_firma', 'La Casa del Pueblo', ['group' => 'Portada · Inicio', 'label' => 'Quién firma la cita'])</span></div>
    </div>
  </div>

  @include('sitio::partials.carrusel', ['diapositivas' => $diapositivas])

  <section id="quienes-somos">
    <div class="wrap two">
      <div>
        <h2 data-ms-field="inicio.somos.titulo">@msText('inicio.somos.titulo', 'Un espacio abierto para nuestra gente.', ['group' => 'Portada · Quiénes somos', 'label' => 'Titular'])</h2>
        <p data-ms-field="inicio.somos.parrafo1">@msText('inicio.somos.parrafo1', 'Somos un espacio de encuentro y participación ciudadana en Paso de Ovejas, donde las personas pueden compartir inquietudes, expresar propuestas y recibir orientación.', ['group' => 'Portada · Quiénes somos', 'label' => 'Párrafo 1 (columna izquierda)'])</p>
        <p data-ms-field="inicio.somos.parrafo2">@msText('inicio.somos.parrafo2', 'Queremos mantener una relación cercana con las familias y las comunidades, construyendo canales de comunicación que permitan conocer sus necesidades.', ['group' => 'Portada · Quiénes somos', 'label' => 'Párrafo 2 (columna izquierda)'])</p>
      </div>
      <div>
        <p data-ms-field="inicio.somos.parrafo3">@msText('inicio.somos.parrafo3', 'Desde la cabecera municipal hasta nuestras localidades y comunidades rurales, queremos construir una relación basada en el diálogo, la participación y el compromiso con nuestra gente.', ['group' => 'Portada · Quiénes somos', 'label' => 'Párrafo 3 (columna derecha)'])</p>
        <p data-ms-field="inicio.somos.transparencia">@msText('inicio.somos.transparencia', '<strong>Transparencia:</strong> La Casa del Pueblo no es una oficina del Ayuntamiento ni otorga trámites o apoyos oficiales por sí misma.', ['group' => 'Portada · Quiénes somos', 'label' => 'Transparencia (qué es y qué no es la Casa)'])</p>
      </div>
    </div>
  </section>

  <section class="alt" id="atencion-ciudadana">
    <div class="wrap">
      <h2 data-ms-field="inicio.atencion.titulo">@msText('inicio.atencion.titulo', '¿Cómo podemos orientarte?', ['group' => 'Portada · Atención ciudadana', 'label' => 'Titular'])</h2>
      <p class="lead" data-ms-field="inicio.atencion.entrada">@msText('inicio.atencion.entrada', 'Escuchamos, orientamos y damos seguimiento a lo que nos plantean las familias.', ['group' => 'Portada · Atención ciudadana', 'label' => 'Entrada'])</p>
      <div class="grid">
        <div class="card"><h3 data-ms-field="inicio.atencion.t1_titulo">@msText('inicio.atencion.t1_titulo', 'Atención ciudadana', ['group' => 'Portada · Atención ciudadana', 'label' => 'Tarjeta 1 · título'])</h3><p data-ms-field="inicio.atencion.t1_texto">@msText('inicio.atencion.t1_texto', 'Escuchamos tus inquietudes y recibimos solicitudes.', ['group' => 'Portada · Atención ciudadana', 'label' => 'Tarjeta 1 · texto'])</p></div>
        <div class="card"><h3 data-ms-field="inicio.atencion.t2_titulo">@msText('inicio.atencion.t2_titulo', 'Campo y comunidades', ['group' => 'Portada · Atención ciudadana', 'label' => 'Tarjeta 2 · título'])</h3><p data-ms-field="inicio.atencion.t2_texto">@msText('inicio.atencion.t2_texto', 'Conocemos las necesidades del sector rural.', ['group' => 'Portada · Atención ciudadana', 'label' => 'Tarjeta 2 · texto'])</p></div>
        <div class="card"><h3 data-ms-field="inicio.atencion.t3_titulo">@msText('inicio.atencion.t3_titulo', 'Orientación social', ['group' => 'Portada · Atención ciudadana', 'label' => 'Tarjeta 3 · título'])</h3><p data-ms-field="inicio.atencion.t3_texto">@msText('inicio.atencion.t3_texto', 'Información y orientación sobre programas y servicios.', ['group' => 'Portada · Atención ciudadana', 'label' => 'Tarjeta 3 · texto'])</p></div>
        <div class="card"><h3 data-ms-field="inicio.atencion.t4_titulo">@msText('inicio.atencion.t4_titulo', 'Participación vecinal', ['group' => 'Portada · Atención ciudadana', 'label' => 'Tarjeta 4 · título'])</h3><p data-ms-field="inicio.atencion.t4_texto">@msText('inicio.atencion.t4_texto', 'Propuestas, reuniones y organización comunitaria.', ['group' => 'Portada · Atención ciudadana', 'label' => 'Tarjeta 4 · texto'])</p></div>
        <div class="card"><h3 data-ms-field="inicio.atencion.t5_titulo">@msText('inicio.atencion.t5_titulo', 'Juventud y oportunidades', ['group' => 'Portada · Atención ciudadana', 'label' => 'Tarjeta 5 · título'])</h3><p data-ms-field="inicio.atencion.t5_texto">@msText('inicio.atencion.t5_texto', 'Espacios de participación e iniciativas juveniles.', ['group' => 'Portada · Atención ciudadana', 'label' => 'Tarjeta 5 · texto'])</p></div>
        <div class="card"><h3 data-ms-field="inicio.atencion.t6_titulo">@msText('inicio.atencion.t6_titulo', 'Mujeres y familias', ['group' => 'Portada · Atención ciudadana', 'label' => 'Tarjeta 6 · título'])</h3><p data-ms-field="inicio.atencion.t6_texto">@msText('inicio.atencion.t6_texto', 'Escucha, información y acompañamiento comunitario.', ['group' => 'Portada · Atención ciudadana', 'label' => 'Tarjeta 6 · texto'])</p></div>
      </div>
      <p class="note" data-ms-field="inicio.atencion.nota">@msText('inicio.atencion.nota', 'Estos rubros son de orientación. No constituyen una promesa de entrega de apoyos ni de prestación de servicios no confirmados. Sobre programas y apoyos, informamos los requisitos oficiales y la instancia que tiene las facultades para otorgarlos.', ['group' => 'Portada · Atención ciudadana', 'label' => 'Nota al pie (aclaración sobre apoyos)'])</p>
    </div>
  </section>

  <section id="gestion-comunitaria">
    <div class="wrap">
      <h2 data-ms-field="inicio.gestion.titulo">@msText('inicio.gestion.titulo', 'Paso de Ovejas se construye entre todas y todos.', ['group' => 'Portada · Gestión comunitaria', 'label' => 'Titular'])</h2>
      <p class="lead" data-ms-field="inicio.gestion.texto">@msText('inicio.gestion.texto', 'Cada comunidad tiene sus propias necesidades, historias y propuestas. Queremos conocerlas y abrir espacios para que sus habitantes participen.', ['group' => 'Portada · Gestión comunitaria', 'label' => 'Texto'])</p>
      {{-- Las localidades: panel → Datos de la Casa → Localidades (admin). --}}
      <ul class="loc" aria-label="@msPlain('inicio.gestion.localidades_etiqueta', 'Localidades', ['group' => 'Portada · Gestión comunitaria', 'label' => 'Nombre de la lista para lectores de pantalla'])" data-ms-field="datos.localidades">
        @foreach ($localidades as $localidad)
          <li>{{ $localidad }}</li>
        @endforeach
      </ul>
      <p class="note" data-ms-field="inicio.gestion.nota">@msText('inicio.gestion.nota', 'Lista preliminar, por confirmar con el catálogo municipal de localidades.', ['group' => 'Portada · Gestión comunitaria', 'label' => 'Nota debajo de las localidades'])</p>
    </div>
  </section>

  <section class="alt" id="noticias">
    <div class="wrap">
      <h2 data-ms-field="inicio.noticias.titulo">@msText('inicio.noticias.titulo', 'Noticias y actividades', ['group' => 'Portada · Noticias y actividades', 'label' => 'Titular'])</h2>
      <p class="lead" data-ms-field="inicio.noticias.entrada">@msText('inicio.noticias.entrada', 'Encuentros comunitarios, jornadas informativas, reuniones vecinales y seguimiento de gestiones.', ['group' => 'Portada · Noticias y actividades', 'label' => 'Entrada'])</p>
      {{-- Las fichas: panel → Noticias y actividades (admin). Cada una lleva a /noticias/{slug}. --}}
      <ul class="news">
        @forelse ($noticias as $noticia)
          @include('sitio::partials.noticia-item', ['noticia' => $noticia])
        @empty
          <li data-ms-field="inicio.noticias.vacio">@msText('inicio.noticias.vacio', 'Muy pronto publicaremos aquí los próximos encuentros, jornadas y avances.', ['group' => 'Portada · Noticias y actividades', 'label' => 'Aviso cuando todavía no hay ninguna publicada'])</li>
        @endforelse
      </ul>
      @if ($hayMasNoticias)
        {{-- → /noticias (el listado completo) --}}
        <p class="mas"><a href="{{ route('noticias.index') }}">@msPlain('inicio.noticias.ver_todas', 'Ver todas las noticias y actividades →', ['group' => 'Portada · Noticias y actividades', 'label' => 'Enlace al listado completo'])</a></p>
      @endif
    </div>
  </section>

  <section id="contacto">
    <div class="wrap">
      <h2 data-ms-field="inicio.contacto.titulo">@msText('inicio.contacto.titulo', 'Estamos cerca de ti.', ['group' => 'Portada · Contacto', 'label' => 'Titular'])</h2>
      {{-- Los valores: panel → Datos de la Casa → Contacto (admin). Vacío = «Por confirmar». --}}
      <dl>
        @foreach ($filasDeContacto as $clave => $rotulo)
          @php
            $valor = match ($clave) {
                'whatsapp' => \CasaDelPueblo\Sitio\Data\Catalogo::whatsappLegible(),
                'facebook' => \CasaDelPueblo\Sitio\Data\Catalogo::facebook(),
                default => trim(microsite_plain('datos.contacto.'.$clave, '')),
            };
            $campo = $clave === 'whatsapp' ? 'datos.contacto.whatsapp_numero' : 'datos.contacto.'.$clave;
          @endphp
          <dt>{{ $rotulo }}</dt>
          <dd data-ms-field="{{ $campo }}">
            @if ($valor === '')
              <span class="por-confirmar">Por confirmar</span>
            @elseif ($clave === 'whatsapp' && $whatsapp !== '')
              <a href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer">{{ $valor }}</a>
            @elseif ($clave === 'facebook')
              <a href="{{ $valor }}" target="_blank" rel="noopener noreferrer">{{ preg_replace('#^https?://(www\.)?#i', '', rtrim($valor, '/')) }}</a>
            @elseif ($clave === 'correo')
              <a href="mailto:{{ $valor }}">{{ $valor }}</a>
            @else
              {{ $valor }}
            @endif
          </dd>
        @endforeach
      </dl>
    </div>
  </section>

  @include('sitio::partials.formulario', ['temas' => $temas, 'whatsapp' => $whatsapp])
@endsection
