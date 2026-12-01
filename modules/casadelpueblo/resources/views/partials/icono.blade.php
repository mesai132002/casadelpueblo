{{--
    LOS ÍCONOS DEL SITIO: trazo de 1.8 px, puntas redondas, en el color del
    texto (currentColor). Dibujados para el sitio, sin librería ni marcas de
    terceros. Decorativos: el texto de al lado dice lo que hacen.

    @param  string  $i      el nombre del ícono (ver la lista)
    @param  string  $clase  (opcional) clases de más
--}}
@php
    $trazos = [
        'charla' => '<path d="M4 5.5h16v10.5H10l-6 4z"/><path d="M8 9.5h8M8 12.5h5"/>',
        'brote' => '<path d="M12 20.5v-8"/><path d="M12 12.5c0-4.2 2.9-6.6 7.5-6.6 0 4.2-2.9 6.6-7.5 6.6z"/><path d="M12 15c0-3.3-2.2-5.4-6.5-5.4 0 3.3 2.2 5.4 6.5 5.4z"/>',
        'brujula' => '<circle cx="12" cy="12" r="8.5"/><path d="M15.5 8.5l-2.2 4.8-4.8 2.2 2.2-4.8z"/>',
        'vecinos' => '<circle cx="9" cy="8.5" r="3"/><circle cx="17" cy="9.5" r="2.4"/><path d="M3.5 19.5c0-3.2 2.5-5.4 5.5-5.4s5.5 2.2 5.5 5.4"/><path d="M15.5 14.4c2.8 0 5 1.8 5 4.6"/>',
        'estrella' => '<path d="M12 3.5l2.4 5.3 5.6.6-4.2 3.8 1.2 5.6L12 16l-5 2.8 1.2-5.6L4 9.4l5.6-.6z"/>',
        'familia' => '<path d="M4 11 12 4l8 7v9H4z"/><path d="M12 17.6s-3.2-1.9-3.2-4a1.7 1.7 0 0 1 3.2-.8 1.7 1.7 0 0 1 3.2.8c0 2.1-3.2 4-3.2 4z"/>',
        'mas' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 8v8M8 12h8"/>',
        'mensaje' => '<path d="M20 11.6a8 8 0 0 1-11.7 7.1L4 20l1.3-4.1A8 8 0 1 1 20 11.6z"/><path d="M9.2 9c.3 2.6 2.4 4.8 5.2 5.3l1-1.2-1.8-.9-.8.8c-1-.4-1.8-1.2-2.2-2.2l.8-.8-.9-1.8z"/>',
        'correo' => '<rect x="3.5" y="5.5" width="17" height="13" rx="2"/><path d="M4 7l8 6 8-6"/>',
        'red' => '<rect x="3.5" y="3.5" width="17" height="17" rx="4"/><path d="M13.6 20.5v-7h2.3l.4-2.7h-2.7V9.2c0-.8.3-1.3 1.4-1.3h1.4V5.5c-.6-.1-1.4-.1-2.1-.1-2.1 0-3.5 1.3-3.5 3.6v1.8H8.5v2.7h2.3v7"/>',
        'pin' => '<path d="M12 21s-6.5-6-6.5-11a6.5 6.5 0 0 1 13 0c0 5-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.4"/>',
        'reloj' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
        'persona' => '<circle cx="12" cy="8.5" r="3.5"/><path d="M5 20c0-3.9 3.1-6.5 7-6.5s7 2.6 7 6.5"/>',
        'flecha' => '<path d="M5 12h14"/><path d="M13 6l6 6-6 6"/>',
        'izquierda' => '<path d="M15 6l-6 6 6 6"/>',
        'derecha' => '<path d="M9 6l6 6-6 6"/>',
        'abajo' => '<path d="M6 9l6 6 6-6"/>',
        'arriba' => '<path d="M12 19V5M6 11l6-6 6 6"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'cerrar' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'casa' => '<path d="M4 11 12 4l8 7"/><path d="M6 9.5V20h12V9.5"/><path d="M10 20v-5h4v5"/>',
        'cuadros' => '<rect x="4" y="4" width="7" height="7" rx="1.5"/><rect x="13" y="4" width="7" height="7" rx="1.5"/><rect x="4" y="13" width="7" height="7" rx="1.5"/><rect x="13" y="13" width="7" height="7" rx="1.5"/>',
        'periodico' => '<path d="M5 5h11v14H6.5A1.5 1.5 0 0 1 5 17.5z"/><path d="M16 9h3v8.5a1.5 1.5 0 0 1-3 0"/><path d="M8 9h5M8 12.5h5M8 16h3"/>',
        'info' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 11v5"/><path d="M12 7.8v.4"/>',
        'escudo' => '<path d="M12 3.5 19 6v5.5c0 4.4-3 7.7-7 9-4-1.3-7-4.6-7-9V6z"/><path d="M9 12l2 2 4-4"/>',
        'calendario' => '<rect x="4" y="5.5" width="16" height="15" rx="2"/><path d="M4 10h16M8.5 3.5v4M15.5 3.5v4"/>',
        'mapa' => '<path d="M9 4.5 3.5 6.5v13L9 17.5l6 2 5.5-2v-13L15 6.5z"/><path d="M9 4.5v13M15 6.5v13"/>',
        'pausa' => '<path d="M9 6v12M15 6v12"/>',
        'cheque' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
    ];
@endphp
<svg class="cp-icono {{ $clase ?? '' }}" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $trazos[$i] ?? '' !!}</svg>
