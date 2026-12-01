{{-- GESTIÓN COMUNITARIA B · Cinta que corre. La cifra de localidades en
     grande y las localidades pasando despacio (CSS; la lista va dos veces
     para dar la vuelta sin salto, la segunda escondida al lector de
     pantalla). Se detiene al tocarla, con el botón de pausa
     (laboratorio.js, data-cp-cinta) y con «reducir movimiento». --}}
<section class="cp-seccion cp-comunidades cp-comunidades--b" data-cp-ancla="gestion-comunitaria">
  <div class="cp-envoltura cp-comunidades__cabeza">
    <div>
      <p class="cp-antetitulo">{!! $tx('general.menu.gestion') !!}</p>
      <h2 class="cp-titulo">{!! $tx('inicio.gestion.titulo') !!}</h2>
      <p class="cp-entrada">{!! $tx('inicio.gestion.texto') !!}</p>
    </div>
    <p class="cp-cifra"><b>{{ count($localidades) }}</b><span>{{ $tp('inicio.gestion.localidades_etiqueta') }}</span></p>
  </div>
  <div class="cp-cinta" data-cp-cinta>
    <div class="cp-cinta__pista">
      @foreach ([false, true] as $copia)
        <ul @if ($copia) aria-hidden="true" class="cp-cinta__copia" @else aria-label="{{ $tp('inicio.gestion.localidades_etiqueta') }}" @endif>
          @foreach ($localidades as $localidad)
            <li>
              <button type="button" @class(['cp-chip', 'cp-chip--cabecera' => str_contains(mb_strtolower($localidad), 'cabecera')]) data-lab-al-formulario data-localidad="{{ $localidad }}" @if ($copia) tabindex="-1" @endif>
                @include('sitio::laboratorio.icono', ['i' => 'pin']){{ $localidad }}
              </button>
            </li>
          @endforeach
        </ul>
      @endforeach
    </div>
  </div>
  <div class="cp-envoltura cp-comunidades__pie">
    <button type="button" class="cp-redondo" data-cp-cinta-pausa aria-pressed="false" aria-label="Detener la cinta">@include('sitio::laboratorio.icono', ['i' => 'pausa'])</button>
    <a class="cp-enlace-flecha" href="#escuchanos"><span class="lab-nuevo">¿No ves tu comunidad? Escríbenos</span>@include('sitio::laboratorio.icono', ['i' => 'flecha'])</a>
  </div>
  <div class="cp-envoltura">
    <p class="cp-nota">@include('sitio::laboratorio.icono', ['i' => 'info'])<span>{!! $tx('inicio.gestion.nota') !!}</span></p>
  </div>
</section>
