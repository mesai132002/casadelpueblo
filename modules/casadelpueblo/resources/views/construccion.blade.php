@extends('sitio::layouts.app')

{{--
    EL AVISO DE OBRA: lo que ve el público mientras SITIO_EN_CONSTRUCCION no
    sea false en el .env. La vista previa del panel enseña el sitio entero.
--}}

@section('contenido')
  <div class="hero obra">
    <div class="wrap">
      <div>
        <h1 data-ms-field="obra.aviso.titulo">@msText('obra.aviso.titulo', 'Estamos preparando nuestro sitio.', ['group' => 'Aviso de obra', 'label' => 'Titular'])</h1>
        <p data-ms-field="obra.aviso.texto">@msText('obra.aviso.texto', 'Muy pronto podrás conocer La Casa del Pueblo de Paso de Ovejas, Veracruz, y compartirnos tus inquietudes y propuestas.', ['group' => 'Aviso de obra', 'label' => 'Texto'])</p>
      </div>
      <div class="bubble"><span class="burbuja__cita">@msText('inicio.hero.cita', '“Paso de Ovejas tiene historia, identidad, trabajo y mucho futuro.”', ['group' => 'Portada · Inicio', 'label' => 'Cita de la burbuja dorada'])</span><span>@msText('inicio.hero.cita_firma', 'La Casa del Pueblo', ['group' => 'Portada · Inicio', 'label' => 'Quién firma la cita'])</span></div>
    </div>
  </div>
@endsection
