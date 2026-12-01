{{-- QUEREMOS ESCUCHARTE B · Una hoja, con los temas a la vista. Todo en una
     hoja, pero con los temas como botones, nombre y teléfono lado a lado en
     pantallas anchas, y a la izquierda la otra vía: «¿Prefieres hablar?»
     (texto NUEVO) → WhatsApp. EN EL LABORATORIO NO SE ENVÍA NADA. --}}
@php($lista = 'cp-localidades-'.\Illuminate\Support\Str::random(6))
<section class="cp-seccion cp-escuchanos cp-escuchanos--b" data-cp-ancla="escuchanos">
  <div class="cp-envoltura cp-escuchanos__rejilla">
    <div class="cp-escuchanos__texto">
      <h2 class="cp-titulo">{!! $tx('inicio.formulario.titulo') !!}</h2>
      <p class="cp-entrada">{!! $tx('inicio.formulario.entrada') !!}</p>
      <p class="cp-nota">@include('sitio::laboratorio.icono', ['i' => 'escudo'])<span>{!! $tx('inicio.formulario.nota') !!}</span></p>
      <div class="cp-otra-via">
        <p class="lab-nuevo">¿Prefieres hablar?</p>
        <a class="cp-boton cp-boton--linea" href="{{ $whatsappOFormulario }}">@include('sitio::laboratorio.icono', ['i' => 'mensaje']){!! $tx('inicio.hero.boton_whatsapp') !!}</a>
      </div>
    </div>

    <form class="cp-formulario" data-cp-form novalidate aria-label="{{ $tp('inicio.formulario.etiqueta') }}">
      <div class="cp-formulario__doble">
        <label class="cp-campo"><span>{{ $tp('inicio.formulario.nombre') }}</span><input name="nombre" autocomplete="name" maxlength="160"></label>
        <label class="cp-campo"><span>{{ $tp('inicio.formulario.telefono') }}</span><input name="telefono" type="tel" inputmode="tel" autocomplete="tel" maxlength="40"></label>
      </div>
      <label class="cp-campo"><span>{{ $tp('inicio.formulario.localidad') }}</span><input name="localidad" maxlength="160" list="{{ $lista }}" data-cp-localidad></label>
      <fieldset class="cp-grupo">
        <legend>{{ $tp('inicio.formulario.tema') }}</legend>
        <div class="cp-temas cp-temas--chips">
          @foreach ($temas as $tema)
            <label class="cp-tema"><input type="radio" name="tema" value="{{ $tema }}"><span>{{ $tema }}</span></label>
          @endforeach
        </div>
      </fieldset>
      <label class="cp-campo"><span>{{ $tp('inicio.formulario.descripcion') }}</span><textarea name="descripcion" maxlength="3000"></textarea></label>
      <label class="cp-casilla"><input type="checkbox" name="aviso" value="1"><span>{{ $tp('inicio.formulario.aviso') }} <a href="{{ route('aviso-de-privacidad') }}">{{ $tp('inicio.formulario.aviso_enlace') }}</a>.</span></label>
      <button type="submit" class="cp-boton cp-boton--oro cp-boton--ancho">{{ $tp('inicio.formulario.boton') }}</button>
      <p class="cp-formulario__mensaje" role="status" data-cp-mensaje></p>
      <datalist id="{{ $lista }}">
        @foreach ($localidades as $localidad)
          <option value="{{ $localidad }}"></option>
        @endforeach
      </datalist>
    </form>
  </div>
</section>
