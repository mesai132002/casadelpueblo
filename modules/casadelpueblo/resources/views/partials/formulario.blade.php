{{--
    «QUEREMOS ESCUCHARTE» — el formulario del boceto, ahora AL FINAL de la
    página (#escuchanos; el ancla vieja #solicitud sigue llevando aquí).

    QUÉ PASA AL ENVIAR (POST /solicitud → App\Http\Controllers\SolicitudController):
      1. se GUARDA en la base (panel → Solicitudes), con la fecha del
         consentimiento;
      2. si hay buzón en el .env (SITIO_CORREO_AVISOS), avisa por correo
         (hoy apagado, listo para encenderse);
      3. si ya hay número de WhatsApp en «Datos de la Casa», se abre WhatsApp
         con el mensaje armado, como hacía el boceto.

    Funciona también sin JavaScript (envío normal y vuelta aquí con el aviso).
    JS: casadelpueblo.js §1. El captcha sale solo si hay llaves en el .env.

    @param  array<int, string>  $temas     App\Models\Solicitud::TEMAS
    @param  string              $whatsapp  '' si todavía no hay número
--}}
<section class="alt" id="escuchanos">
  <div class="wrap two">
    <div class="escuchanos__texto">
      <h2 data-ms-field="inicio.formulario.titulo">@msText('inicio.formulario.titulo', 'Queremos escucharte.', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Titular'])</h2>
      <p class="lead" data-ms-field="inicio.formulario.entrada">@msText('inicio.formulario.entrada', '¿Tienes una inquietud, una propuesta o necesitas orientación? Escríbenos.', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Entrada'])</p>
      <p class="note" data-ms-field="inicio.formulario.nota">@msText('inicio.formulario.nota', 'Tus datos se usan solo para dar seguimiento a tu solicitud. Puedes revisar el aviso de privacidad antes de enviarla.', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Nota debajo de la entrada'])</p>
    </div>

    <form id="solicitud" method="post" action="{{ route('solicitud.guardar') }}" novalidate
          data-formulario-solicitud data-con-whatsapp="{{ $whatsapp !== '' ? '1' : '' }}"
          aria-label="@msPlain('inicio.formulario.etiqueta', 'Formulario de solicitud', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Nombre del formulario para lectores de pantalla'])">
      @csrf

      <label>@msPlain('inicio.formulario.nombre', 'Nombre completo', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Rótulo · nombre'])<input name="nombre" required autocomplete="name" maxlength="160" value="{{ old('nombre') }}"></label>
      <p class="err" data-error="nombre">{{ $errors->first('nombre') }}</p>

      <label>@msPlain('inicio.formulario.localidad', 'Comunidad o localidad', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Rótulo · localidad'])<input name="localidad" required maxlength="160" value="{{ old('localidad') }}"></label>
      <p class="err" data-error="localidad">{{ $errors->first('localidad') }}</p>

      <label>@msPlain('inicio.formulario.telefono', 'Teléfono de contacto', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Rótulo · teléfono'])<input name="telefono" type="tel" required autocomplete="tel" inputmode="tel" maxlength="40" value="{{ old('telefono') }}"></label>
      <p class="err" data-error="telefono">{{ $errors->first('telefono') }}</p>

      <label>@msPlain('inicio.formulario.tema', 'Tema de la solicitud', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Rótulo · tema'])
        <select name="tema" required>
          <option value="">@msPlain('inicio.formulario.tema_elige', 'Elige un tema', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Primera opción del tema'])</option>
          {{-- Los temas: App\Models\Solicitud::TEMAS (los valida el servidor). --}}
          @foreach ($temas as $tema)
            <option @selected(old('tema') === $tema)>{{ $tema }}</option>
          @endforeach
        </select>
      </label>
      <p class="err" data-error="tema">{{ $errors->first('tema') }}</p>

      <label>@msPlain('inicio.formulario.descripcion', 'Descripción de la necesidad', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Rótulo · descripción'])<textarea name="descripcion" required maxlength="3000">{{ old('descripcion') }}</textarea></label>
      <p class="err" data-error="descripcion">{{ $errors->first('descripcion') }}</p>

      {{-- La trampa para robots: una persona no la ve ni la llena. --}}
      <div class="trampa" aria-hidden="true">
        <label>No llenes este campo<input name="sitio_web" tabindex="-1" autocomplete="off"></label>
      </div>

      {{-- → /aviso-de-privacidad (route aviso-de-privacidad) --}}
      <label class="chk"><input type="checkbox" name="aviso" value="1" required @checked(old('aviso'))><span>@msPlain('inicio.formulario.aviso', 'Autorizo el tratamiento de mis datos personales conforme al', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Casilla de autorización (antes del enlace)']) <a href="{{ route('aviso-de-privacidad') }}" target="_blank" rel="noopener">@msPlain('inicio.formulario.aviso_enlace', 'aviso de privacidad', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Casilla de autorización · texto del enlace'])</a>.</span></label>
      <p class="err" data-error="aviso">{{ $errors->first('aviso') }}</p>

      @include('sitio::partials.captcha')

      <button class="btn p" type="submit">@msPlain('inicio.formulario.boton', 'Enviar mi solicitud', ['group' => 'Portada · Formulario «Queremos escucharte»', 'label' => 'Botón de enviar'])</button>
      @php($exito = (string) session('solicitud.exito', ''))
      <p class="msg{{ $exito !== '' ? ' msg--ok' : '' }}" id="fmsg" role="status" data-formulario-mensaje>{{ $exito !== '' ? $exito : $errors->first('sitio_web') }}</p>
      @if (session('solicitud.whatsapp'))
        {{-- Sin JavaScript no se puede abrir WhatsApp solo: se ofrece el enlace. --}}
        <p class="msg"><a href="{{ session('solicitud.whatsapp') }}" target="_blank" rel="noopener noreferrer">Abrir WhatsApp con tu mensaje</a></p>
      @endif
    </form>
  </div>
</section>
