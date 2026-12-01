@extends('sitio::layouts.app')

{{--
    /aviso-de-privacidad — el aviso que sostiene la casilla del formulario.

    ES UN BORRADOR DE TRABAJO: el texto definitivo (quién es el responsable de
    los datos y su domicilio) lo tiene que revisar y escribir quien responda
    por La Casa del Pueblo. Se edita entero en el panel (Contenido del sitio →
    Aviso de privacidad). El plazo de conservación y la versión salen del .env
    (SOLICITUDES_MESES, AVISO_PRIVACIDAD_VERSION).

    @param  int     $meses
    @param  string  $version
--}}

@section('titulo', 'Aviso de privacidad')

@section('contenido')
  <header class="cp-cabecera">
    <div class="cp-picado" aria-hidden="true"></div>
    <div class="cp-envoltura cp-cabecera__interior">
      {{-- → la portada --}}
      <p class="cp-migas"><a href="{{ url('/') }}">{{ microsite_plain('noticias.listado.inicio', 'Inicio') }}</a></p>
      <h1 class="cp-cabecera__titulo" data-ms-field="privacidad.cabecera.titulo">@msText('privacidad.cabecera.titulo', 'Aviso de privacidad', ['group' => 'Aviso de privacidad · Texto', 'label' => 'Titular'])</h1>
      <p class="cp-cabecera__entrada">Versión {{ $version }}</p>
    </div>
  </header>

  <section class="cp-seccion">
    <div class="cp-envoltura">
      <div class="cp-prosa cp-texto-largo">
        <div data-ms-field="privacidad.texto.responsable">@msHtml('privacidad.texto.responsable', '<h2>Quién es responsable de tus datos</h2><p>La Casa del Pueblo, en Paso de Ovejas, Veracruz, es responsable del uso y protección de los datos personales que nos compartes en este sitio. El nombre del responsable y su domicilio se publicarán aquí.</p>', ['group' => 'Aviso de privacidad · Texto', 'label' => 'Responsable'])</div>
        <div data-ms-field="privacidad.texto.datos">@msHtml('privacidad.texto.datos', '<h2>Qué datos pedimos y para qué</h2><p>En el formulario «Queremos escucharte» pedimos tu nombre, tu comunidad o localidad, un teléfono de contacto, el tema y la descripción de tu necesidad. Los usamos únicamente para darte orientación y seguimiento a tu solicitud.</p><p>No pedimos datos sensibles. Te pedimos no escribirlos en la descripción.</p>', ['group' => 'Aviso de privacidad · Texto', 'label' => 'Datos y finalidad'])</div>
        <div data-ms-field="privacidad.texto.whatsapp">@msHtml('privacidad.texto.whatsapp', '<h2>WhatsApp</h2><p>Al enviar el formulario, si lo eliges, se abre WhatsApp con tu mensaje listo para enviarlo. Lo que compartas por WhatsApp se rige también por los términos de ese servicio.</p>', ['group' => 'Aviso de privacidad · Texto', 'label' => 'WhatsApp'])</div>
        <div>
          <h2>Cuánto tiempo los guardamos</h2>
          <p>Tus datos se conservan {{ $meses > 0 ? 'hasta '.$meses.' meses' : 'el tiempo necesario para atender tu solicitud' }} y después se borran.</p>
        </div>
        <div data-ms-field="privacidad.texto.derechos">@msHtml('privacidad.texto.derechos', '<h2>Tus derechos</h2><p>Puedes pedir el acceso, la corrección o la cancelación de tus datos, u oponerte a su uso, escribiéndonos o acudiendo a La Casa del Pueblo con los datos de contacto que aparecen en la página principal.</p><p>No compartimos tus datos con terceros, salvo las autoridades que lo requieran conforme a la ley.</p>', ['group' => 'Aviso de privacidad · Texto', 'label' => 'Derechos (ARCO) y transferencias'])</div>
      </div>
    </div>
  </section>
@endsection
