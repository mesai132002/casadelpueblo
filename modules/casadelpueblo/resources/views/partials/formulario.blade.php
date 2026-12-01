{{--
    «QUEREMOS ESCUCHARTE» (diseño nuevo, «Escúchanos A · en tres pasos») — al
    FINAL de la portada (#escuchanos; el ancla vieja #solicitud es el
    formulario mismo).

    LOS TRES PASOS: tus datos → qué necesitas (los temas como botones con
    ícono) → revisa y envía (un resumen, la casilla del aviso y el captcha).
    Están APILADOS en la misma celda: el formulario mide lo que el paso más
    alto y cambiar de paso no mueve la página. «Siguiente» revisa que el paso
    esté completo (con los mismos avisos del servidor, SolicitudRequest).
    Sin JavaScript se ven los tres pasos seguidos y se envía igual.

    QUÉ PASA AL ENVIAR (POST /solicitud → App\Http\Controllers\SolicitudController):
      1. se GUARDA en la base (panel → Solicitudes), con la fecha del
         consentimiento;
      2. si hay buzón en el .env (SITIO_CORREO_AVISOS), avisa por correo;
      3. si ya hay número de WhatsApp en «Datos de la Casa», se abre WhatsApp
         con el mensaje armado.
    Si el servidor devuelve un error, el formulario vuelve al paso del campo.

    Se llenan desde otras partes de la portada (casadelpueblo.js §6): tocar
    una localidad la escribe aquí (paso 1); una respuesta de la conversación
    de «Contáctanos» elige el tema (paso 2).

    JS: casadelpueblo.js §1 (envío) y §6 (pasos). El captcha sale solo si hay
    llaves en el .env.

    @param  array<int, string>  $temas        App\Models\Solicitud::TEMAS
    @param  array<int, string>  $localidades  Datos de la Casa (sugerencias)
--}}
@php
    // Los avisos de «falta este dato»: los MISMOS del servidor.
    $faltas = (new \App\Http\Requests\SolicitudRequest)->messages();

    // El ícono de cada tema (en el mismo orden que Solicitud::TEMAS).
    $iconoDeTema = static fn (string $tema): string => match ($tema) {
        'Atención ciudadana' => 'charla',
        'Campo y comunidades' => 'brote',
        'Orientación social' => 'brujula',
        'Participación vecinal' => 'vecinos',
        'Juventud' => 'estrella',
        'Mujeres y familias' => 'familia',
        default => 'mas',
    };

    // Al volver del envío SIN JavaScript con un error: el paso de ese campo.
    $pasoInicial = match (true) {
        $errors->hasAny(['nombre', 'localidad', 'telefono']) => 0,
        $errors->hasAny(['tema', 'descripcion']) => 1,
        $errors->any() => 2,
        default => 0,
    };

    $exito = (string) session('solicitud.exito', '');
    $siguiente = microsite_plain('inicio.formulario.siguiente', 'Siguiente');
    $atras = microsite_plain('inicio.formulario.atras', 'Atrás');
@endphp
<section class="cp-seccion cp-seccion--sec cp-escuchanos" id="escuchanos">
  <div class="cp-envoltura cp-escuchanos__rejilla">
    <div class="cp-escuchanos__texto">
      <h2 class="cp-titulo" data-ms-field="inicio.formulario.titulo">@msText('inicio.formulario.titulo', 'Queremos escucharte.', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Titular'])</h2>
      <p class="cp-entrada" data-ms-field="inicio.formulario.entrada">@msText('inicio.formulario.entrada', '¿Tienes una inquietud, una propuesta o necesitas orientación? Escríbenos.', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Entrada'])</p>
      <p class="cp-nota">@include('sitio::partials.icono', ['i' => 'escudo'])<span data-ms-field="inicio.formulario.nota">@msText('inicio.formulario.nota', 'Tus datos se usan solo para dar seguimiento a tu solicitud. Puedes revisar el aviso de privacidad antes de enviarla.', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Nota debajo de la entrada'])</span></p>
      {{-- La otra vía: WhatsApp. Solo cuando ya hay número en Datos de la Casa. --}}
      @if ($whatsapp !== '')
        <div class="cp-otra-via">
          <p data-ms-field="inicio.formulario.otra_via">@msText('inicio.formulario.otra_via', '¿Prefieres hablar?', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Encima del botón de WhatsApp (sale cuando hay número)'])</p>
          {{-- → WhatsApp (Datos de la Casa) --}}
          <a class="cp-boton cp-boton--linea" href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer">@include('sitio::partials.icono', ['i' => 'mensaje']){!! microsite_text('inicio.hero.boton_whatsapp') !!}</a>
        </div>
      @endif
    </div>

    <form id="solicitud" class="cp-formulario cp-pasos" method="post" action="{{ route('solicitud.guardar') }}" novalidate
          data-formulario-solicitud data-con-whatsapp="{{ $whatsapp !== '' ? '1' : '' }}"
          data-cp-pasos data-cp-paso-inicial="{{ $pasoInicial }}"
          data-cp-paso-de="@msPlain('inicio.formulario.paso_de', 'Paso :n de :total', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Encima de cada paso (:n = el paso, :total = cuántos son)'])"
          aria-label="@msPlain('inicio.formulario.etiqueta', 'Formulario de solicitud', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Nombre del formulario para lectores de pantalla'])">
      @csrf
      <ol class="cp-pasos__progreso" aria-hidden="true"><li class="es-hecho"></li><li></li><li></li></ol>
      <p class="cp-pasos__estado" data-cp-pasos-estado></p>

      <div class="cp-pasos__pila">
        {{-- PASO 1 · Tus datos --}}
        <fieldset class="cp-paso es-actual" data-cp-paso>
          <legend data-ms-field="inicio.formulario.paso1">@msPlain('inicio.formulario.paso1', 'Tus datos', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Paso 1 · título'])</legend>

          <label class="cp-campo"><span>@msPlain('inicio.formulario.nombre', 'Nombre completo', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Rótulo · nombre'])</span>
            <input name="nombre" required autocomplete="name" maxlength="160" value="{{ old('nombre') }}"
                   data-cp-resumen="{{ microsite_plain('inicio.formulario.nombre') }}" data-cp-falta="{{ $faltas['nombre.required'] }}"></label>
          <p class="cp-error" data-error="nombre">{{ $errors->first('nombre') }}</p>

          <label class="cp-campo"><span>@msPlain('inicio.formulario.localidad', 'Comunidad o localidad', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Rótulo · localidad'])</span>
            <input name="localidad" required maxlength="160" list="cp-localidades" value="{{ old('localidad') }}" data-cp-localidad
                   data-cp-resumen="{{ microsite_plain('inicio.formulario.localidad') }}" data-cp-falta="{{ $faltas['localidad.required'] }}"></label>
          <p class="cp-error" data-error="localidad">{{ $errors->first('localidad') }}</p>

          <label class="cp-campo"><span>@msPlain('inicio.formulario.telefono', 'Teléfono de contacto', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Rótulo · teléfono'])</span>
            <input name="telefono" type="tel" required autocomplete="tel" inputmode="tel" maxlength="40" value="{{ old('telefono') }}"
                   data-cp-resumen="{{ microsite_plain('inicio.formulario.telefono') }}" data-cp-falta="{{ $faltas['telefono.required'] }}"></label>
          <p class="cp-error" data-error="telefono">{{ $errors->first('telefono') }}</p>

          <div class="cp-paso__botones">
            <button type="button" class="cp-boton cp-boton--guinda" data-cp-siguiente><span data-ms-field="inicio.formulario.siguiente">@msPlain('inicio.formulario.siguiente', 'Siguiente', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Botón «Siguiente» (pasos 1 y 2)'])</span>@include('sitio::partials.icono', ['i' => 'flecha'])</button>
          </div>
        </fieldset>

        {{-- PASO 2 · Qué necesitas --}}
        <fieldset class="cp-paso" data-cp-paso>
          <legend data-ms-field="inicio.formulario.paso2">@msPlain('inicio.formulario.paso2', '¿Qué necesitas?', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Paso 2 · título'])</legend>

          <fieldset class="cp-grupo">
            <legend>@msPlain('inicio.formulario.tema', 'Tema de la solicitud', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Rótulo · tema'])</legend>
            <div class="cp-temas">
              {{-- Los temas: App\Models\Solicitud::TEMAS (los valida el servidor). --}}
              @foreach ($temas as $tema)
                <label class="cp-tema"><input type="radio" name="tema" value="{{ $tema }}" required @checked(old('tema') === $tema)
                       data-cp-resumen="{{ microsite_plain('inicio.formulario.tema') }}" data-cp-falta="{{ $faltas['tema.required'] }}"><span>@include('sitio::partials.icono', ['i' => $iconoDeTema($tema)]){{ $tema }}</span></label>
              @endforeach
            </div>
          </fieldset>
          <p class="cp-error" data-error="tema">{{ $errors->first('tema') }}</p>

          <label class="cp-campo"><span>@msPlain('inicio.formulario.descripcion', 'Descripción de la necesidad', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Rótulo · descripción'])</span>
            <textarea name="descripcion" required maxlength="3000"
                      data-cp-resumen="{{ microsite_plain('inicio.formulario.descripcion') }}" data-cp-falta="{{ $faltas['descripcion.required'] }}">{{ old('descripcion') }}</textarea></label>
          <p class="cp-error" data-error="descripcion">{{ $errors->first('descripcion') }}</p>

          <div class="cp-paso__botones">
            <button type="button" class="cp-boton cp-boton--linea" data-cp-atras>@include('sitio::partials.icono', ['i' => 'izquierda'])<span data-ms-field="inicio.formulario.atras">@msPlain('inicio.formulario.atras', 'Atrás', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Botón «Atrás» (pasos 2 y 3)'])</span></button>
            <button type="button" class="cp-boton cp-boton--guinda" data-cp-siguiente><span>{{ $siguiente }}</span>@include('sitio::partials.icono', ['i' => 'flecha'])</button>
          </div>
        </fieldset>

        {{-- PASO 3 · Revisa y envía --}}
        <fieldset class="cp-paso" data-cp-paso>
          <legend data-ms-field="inicio.formulario.paso3">@msPlain('inicio.formulario.paso3', 'Revisa y envía', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Paso 3 · título'])</legend>

          {{-- El resumen de lo escrito (lo pinta el guion). --}}
          <dl class="cp-pasos__resumen" data-cp-resumen-lista></dl>

          {{-- La trampa para robots: una persona no la ve ni la llena. --}}
          <div class="cp-trampa" aria-hidden="true">
            <label>No llenes este campo<input name="sitio_web" tabindex="-1" autocomplete="off"></label>
          </div>

          {{-- → /aviso-de-privacidad (route aviso-de-privacidad), en otra pestaña para no perder lo escrito --}}
          <label class="cp-casilla"><input type="checkbox" name="aviso" value="1" required @checked(old('aviso')) data-cp-falta="{{ $faltas['aviso.accepted'] }}"><span>@msPlain('inicio.formulario.aviso', 'Autorizo el tratamiento de mis datos personales conforme al', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Casilla de autorización (antes del enlace)']) <a href="{{ route('aviso-de-privacidad') }}" target="_blank" rel="noopener">@msPlain('inicio.formulario.aviso_enlace', 'aviso de privacidad', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Casilla de autorización · texto del enlace'])</a>.</span></label>
          <p class="cp-error" data-error="aviso">{{ $errors->first('aviso') }}</p>

          @include('sitio::partials.captcha')

          <div class="cp-paso__botones">
            <button type="button" class="cp-boton cp-boton--linea" data-cp-atras>@include('sitio::partials.icono', ['i' => 'izquierda'])<span>{{ $atras }}</span></button>
            <button type="submit" class="cp-boton cp-boton--oro">@msPlain('inicio.formulario.boton', 'Enviar mi solicitud', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Botón de enviar'])</button>
          </div>
        </fieldset>
      </div>

      <p @class(['cp-formulario__mensaje', 'cp-formulario__mensaje--ok' => $exito !== '']) role="status" data-formulario-mensaje>{{ $exito !== '' ? $exito : $errors->first('sitio_web') }}</p>
      @if (session('solicitud.whatsapp'))
        {{-- Sin JavaScript no se puede abrir WhatsApp solo: se ofrece el enlace. --}}
        <p class="cp-formulario__mensaje"><a href="{{ session('solicitud.whatsapp') }}" target="_blank" rel="noopener noreferrer">Abrir WhatsApp con tu mensaje</a></p>
      @endif

      {{-- Las localidades de Datos de la Casa, como sugerencias del campo. --}}
      <datalist id="cp-localidades">
        @foreach ($localidades as $localidad)
          <option value="{{ $localidad }}"></option>
        @endforeach
      </datalist>
    </form>
  </div>
</section>
