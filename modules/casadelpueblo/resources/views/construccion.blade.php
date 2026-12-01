@extends('sitio::layouts.app')

{{--
    EL AVISO DE OBRA: lo que ve el público mientras SITIO_EN_CONSTRUCCION no
    sea false en el .env. La vista previa del panel enseña el sitio entero.

    Con el diseño nuevo: la portada guinda con su cita dorada. @section('obra')
    le dice al molde que enseñe la barra sin menú y el pie sin secciones ni
    enlaces (todavía no llevarían a ninguna parte).
--}}

@section('obra', '1')

@section('contenido')
  <section class="cp-portada cp-obra" id="inicio">
    <div class="cp-picado" aria-hidden="true"></div>
    <div class="cp-envoltura cp-portada__rejilla">
      <div class="cp-portada__texto">
        <p class="cp-portada__lugar">@include('sitio::partials.icono', ['i' => 'pin']){!! microsite_text('general.marca.lugar') !!}</p>
        <h1 class="cp-portada__titulo cp-obra__titulo" data-ms-field="obra.aviso.titulo">@msText('obra.aviso.titulo', 'Estamos preparando nuestro sitio.', ['group' => 'Aviso de obra', 'label' => 'Titular'])</h1>
        <p class="cp-portada__entrada" data-ms-field="obra.aviso.texto">@msText('obra.aviso.texto', 'Muy pronto podrás conocer La Casa del Pueblo de Paso de Ovejas, Veracruz, y compartirnos tus inquietudes y propuestas.', ['group' => 'Aviso de obra', 'label' => 'Texto'])</p>
      </div>
      <figure class="cp-cita">
        <blockquote>@msText('inicio.hero.cita', '“Paso de Ovejas tiene historia, identidad, trabajo y mucho futuro.”', ['group' => 'Portada · Inicio', 'label' => 'Cita de la burbuja dorada'])</blockquote>
        <figcaption>@msText('inicio.hero.cita_firma', 'La Casa del Pueblo', ['group' => 'Portada · Inicio', 'label' => 'Quién firma la cita'])</figcaption>
      </figure>
    </div>
  </section>
@endsection
