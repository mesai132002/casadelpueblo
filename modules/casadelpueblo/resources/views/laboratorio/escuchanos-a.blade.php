{{-- QUEREMOS ESCUCHARTE A · En tres pasos. Tus datos → qué necesitas (temas
     como botones con ícono) → revisa y envía (resumen + aviso). Sin JS se
     ven los tres pasos seguidos; laboratorio.js (data-cp-pasos) los separa.
     EN EL LABORATORIO NO SE ENVÍA NADA: no tiene action, y el guion lo
     detiene. En la página iría a POST /solicitud, como hoy. Los nombres de
     los pasos, «Siguiente» y «Atrás» son textos NUEVOS. --}}
@php($lista = 'cp-localidades-'.\Illuminate\Support\Str::random(6))
<section class="cp-seccion cp-seccion--sec cp-escuchanos cp-escuchanos--a" data-cp-ancla="escuchanos">
  <div class="cp-envoltura cp-escuchanos__rejilla">
    <div class="cp-escuchanos__texto">
      <h2 class="cp-titulo">{!! $tx('inicio.formulario.titulo') !!}</h2>
      <p class="cp-entrada">{!! $tx('inicio.formulario.entrada') !!}</p>
      <p class="cp-nota">@include('sitio::laboratorio.icono', ['i' => 'escudo'])<span>{!! $tx('inicio.formulario.nota') !!}</span></p>
      {{-- Con 'otraVia' => true (la elegida): la otra vía de la propuesta B. --}}
      @if ($otraVia ?? false)
        <div class="cp-otra-via">
          <p class="lab-nuevo">¿Prefieres hablar?</p>
          <a class="cp-boton cp-boton--linea" href="{{ $whatsappOFormulario }}">@include('sitio::laboratorio.icono', ['i' => 'mensaje']){!! $tx('inicio.hero.boton_whatsapp') !!}</a>
        </div>
      @endif
    </div>

    <form class="cp-formulario cp-pasos" data-cp-form data-cp-pasos novalidate aria-label="{{ $tp('inicio.formulario.etiqueta') }}">
      <ol class="cp-pasos__progreso" aria-hidden="true"><li class="es-hecho"></li><li></li><li></li></ol>
      <p class="cp-pasos__estado"><span class="lab-nuevo" data-cp-pasos-estado>Paso 1 de 3</span></p>

      {{-- Los tres pasos, apilados en la misma celda: el formulario mide lo que
           el paso más alto, y cambiar de paso no mueve la página (report,
           «Details for …/muestra» 4). --}}
      <div class="cp-pasos__pila">
      <fieldset class="cp-paso es-actual" data-cp-paso>
        <legend><span class="lab-nuevo">Tus datos</span></legend>
        <label class="cp-campo"><span>{{ $tp('inicio.formulario.nombre') }}</span><input name="nombre" autocomplete="name" maxlength="160" data-cp-resumen="{{ $tp('inicio.formulario.nombre') }}"></label>
        <label class="cp-campo"><span>{{ $tp('inicio.formulario.localidad') }}</span><input name="localidad" maxlength="160" list="{{ $lista }}" data-cp-localidad data-cp-resumen="{{ $tp('inicio.formulario.localidad') }}"></label>
        <label class="cp-campo"><span>{{ $tp('inicio.formulario.telefono') }}</span><input name="telefono" type="tel" inputmode="tel" autocomplete="tel" maxlength="40" data-cp-resumen="{{ $tp('inicio.formulario.telefono') }}"></label>
        <div class="cp-paso__botones">
          <button type="button" class="cp-boton cp-boton--guinda" data-cp-siguiente><span class="lab-nuevo">Siguiente</span>@include('sitio::laboratorio.icono', ['i' => 'flecha'])</button>
        </div>
      </fieldset>

      <fieldset class="cp-paso" data-cp-paso>
        <legend><span class="lab-nuevo">¿Qué necesitas?</span></legend>
        <fieldset class="cp-grupo">
          <legend>{{ $tp('inicio.formulario.tema') }}</legend>
          <div class="cp-temas">
            @foreach ($temas as $tema)
              <label class="cp-tema"><input type="radio" name="tema" value="{{ $tema }}" data-cp-resumen="{{ $tp('inicio.formulario.tema') }}"><span>@include('sitio::laboratorio.icono', ['i' => $iconoDeTema($tema)]){{ $tema }}</span></label>
            @endforeach
          </div>
        </fieldset>
        <label class="cp-campo"><span>{{ $tp('inicio.formulario.descripcion') }}</span><textarea name="descripcion" maxlength="3000" data-cp-resumen="{{ $tp('inicio.formulario.descripcion') }}"></textarea></label>
        <div class="cp-paso__botones">
          <button type="button" class="cp-boton cp-boton--linea" data-cp-atras>@include('sitio::laboratorio.icono', ['i' => 'izquierda'])<span class="lab-nuevo">Atrás</span></button>
          <button type="button" class="cp-boton cp-boton--guinda" data-cp-siguiente><span class="lab-nuevo">Siguiente</span>@include('sitio::laboratorio.icono', ['i' => 'flecha'])</button>
        </div>
      </fieldset>

      <fieldset class="cp-paso" data-cp-paso>
        <legend><span class="lab-nuevo">Revisa y envía</span></legend>
        <dl class="cp-pasos__resumen" data-cp-resumen-lista></dl>
        <label class="cp-casilla"><input type="checkbox" name="aviso" value="1"><span>{{ $tp('inicio.formulario.aviso') }} <a href="{{ route('aviso-de-privacidad') }}">{{ $tp('inicio.formulario.aviso_enlace') }}</a>.</span></label>
        <div class="cp-paso__botones">
          <button type="button" class="cp-boton cp-boton--linea" data-cp-atras>@include('sitio::laboratorio.icono', ['i' => 'izquierda'])<span class="lab-nuevo">Atrás</span></button>
          <button type="submit" class="cp-boton cp-boton--oro">{{ $tp('inicio.formulario.boton') }}</button>
        </div>
      </fieldset>
      </div>

      <p class="cp-formulario__mensaje" role="status" data-cp-mensaje></p>
      <datalist id="{{ $lista }}">
        @foreach ($localidades as $localidad)
          <option value="{{ $localidad }}"></option>
        @endforeach
      </datalist>
    </form>
  </div>
</section>
