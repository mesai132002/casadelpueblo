{{--
    EL PIE (el del boceto): la firma y la aclaración de qué es el sitio.

    La aclaración se mantiene a propósito: el sitio NO sustituye a las oficinas
    del Ayuntamiento. La naturaleza de la iniciativa (ciudadana o partidista)
    está pendiente de escribirse en el panel (Contenido del sitio → General ·
    Pie de página).
--}}
@php($copyright = trim(microsite_plain('general.pie.copyright', '')))
<footer>
  <div class="wrap">
    <p data-ms-field="general.pie.firma">@msText('general.pie.firma', '<strong>La Casa del Pueblo · Paso de Ovejas, Veracruz.</strong> Aquí tu voz cuenta.', ['group' => 'General · Pie de página', 'label' => 'Firma'])</p>
    <p data-ms-field="general.pie.aclaracion">@msText('general.pie.aclaracion', 'Este sitio no sustituye a las oficinas oficiales del Ayuntamiento.', ['group' => 'General · Pie de página', 'label' => 'Aclaración (qué es este sitio)'])</p>
    <p>
      {{-- Vacío en el panel = «© » y el año, que se actualiza solo. --}}
      @if ($copyright !== '')
        {{ $copyright }}
      @else
        © {{ now()->year }} La Casa del Pueblo
      @endif
      · <a href="{{ route('aviso-de-privacidad') }}">@msPlain('general.pie.privacidad', 'Aviso de privacidad', ['group' => 'General · Pie de página', 'label' => 'Enlace al aviso de privacidad'])</a>
    </p>
  </div>
</footer>
