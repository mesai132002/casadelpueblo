{{--
    UN BOTÓN DE CONTACTO en medio del texto de una noticia
    (App\Contenido\Bloques\ContactoBloque). La dirección sale de «Datos de la
    Casa» (WhatsApp, correo, Facebook) o es el formulario de la portada, nunca
    de la noticia: cambiar el número lo cambia en todas.
--}}
<p class="prosa__accion prosa__accion--{{ $alineacion }}">
    <a class="{{ $estilo === 'enlace' ? 'prosa__enlace' : ($estilo === 'linea' ? 'btn btn--linea' : 'btn p') }}"
       href="{{ $url }}"@if ($externo) target="_blank" rel="noopener noreferrer"@endif>{{ $texto }}@if ($estilo === 'enlace') →@endif</a>
</p>
