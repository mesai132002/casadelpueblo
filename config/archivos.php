<?php

/*
|--------------------------------------------------------------------------
| ARCHIVOS QUE SE SUBEN DESDE EL PANEL
|--------------------------------------------------------------------------
|
| Punto 5 del encargo de la tercera ronda: quien administra sube la fotografía
| tal como salió del teléfono (4 000 px, 8 MB) o el PDF que escaneó la oficina
| (30 MB por seis hojas). Nada de eso se ve mejor en la página, pero sí llena el
| disco y hace lento el sitio a quien lo visita con datos móviles.
|
| Por eso todo archivo que entra por un formulario del panel pasa antes por
| App\Archivos\Compresor, que lo REESCRIBE EN SU SITIO (en el temporal de
| Livewire, antes de moverlo a su carpeta definitiva). Lo que se guarda ya es la
| versión ligera: no queda un original enorme escondido en ningún lado.
|
| ESTO NO ES UNA MEDIDA DE SEGURIDAD y no sustituye a ninguna. Quien decide QUÉ
| puede entrar sigue siendo la lista blanca de tipos del formulario y la de la
| colección del modelo; el tamaño máximo lo sigue poniendo ->maxSize(). La
| compresión solo hace que lo que SÍ entra ocupe lo razonable.
|
| Viene de disfrutacms (config/archivos.php), donde lleva funcionando desde
| agosto de 2026. Se copia con sus comentarios porque cada número de aquí es la
| conclusión de una medición, no una preferencia.
|
*/

return [

    /*
    | ¿Comprimir? Se puede apagar entero desde el .env si algún día hace falta
    | subir un original intacto para una prueba. Apagarlo NO quita los límites
    | de tamaño ni las listas blancas de tipos.
    */
    'comprimir' => (bool) env('ARCHIVOS_COMPRIMIR', true),

    'imagenes' => [

        /*
        | Lado máximo, en píxeles. Una imagen más grande se reduce hasta caber
        | en este cuadro CONSERVANDO su proporción (nunca se recorta ni se
        | estira). 2 400 px es más de lo que necesita cualquier pantalla de este
        | sitio: la imagen más ancha que se pinta —la portada de un evento
        | destacado— no pasa de 900 px de CSS, o sea 1 800 en pantalla del
        | doble de densidad.
        */
        'lado_maximo' => (int) env('ARCHIVOS_IMAGEN_LADO', 2400),

        /*
        | Calidad de recodificación (1–100). 82 es el punto en el que una
        | fotografía deja de distinguirse del original a simple vista y ya pesa
        | entre un tercio y un quinto.
        */
        'calidad' => (int) env('ARCHIVOS_IMAGEN_CALIDAD', 82),

        /*
        | Por debajo de esto no se toca nada: recodificar un archivo que ya es
        | pequeño solo puede empeorarlo (una segunda pasada de JPEG añade
        | artefactos sin ahorrar casi nada).
        */
        'minimo_kb' => (int) env('ARCHIVOS_IMAGEN_MINIMO_KB', 200),

        /*
        | Techo de memoria MIENTRAS se comprime una imagen, y solo entonces.
        |
        | GD descomprime la imagen entera en RAM, a 4 bytes por píxel, y
        | necesita a la vez la original y la copia reducida: una foto de
        | 4000×3000 son ~48 MB solo la original. Con el memory_limit de 128 MB
        | que trae PHP de fábrica, eso no cabe — y quedarse sin memoria no es
        | una excepción que se pueda atrapar: es un fatal que tira la petición y
        | deja una pantalla en blanco a quien estaba subiendo la foto.
        |
        | App\Archivos\CompresorDeImagenes sube el techo justo antes de abrir la
        | imagen y lo devuelve al salir (en un `finally`), y AUN ASÍ mide antes
        | si cabe: si no cabe, guarda el archivo sin comprimir y lo dice en el
        | registro, que es infinitamente mejor que caerse.
        |
        | Esta máquina tiene GD y no tiene Imagick, así que este número importa.
        */
        'memoria' => env('ARCHIVOS_IMAGEN_MEMORIA', '512M'),

        /*
        | Los formatos que se recodifican.
        |
        | El SVG NO ESTÁ, y por dos motivos que se refuerzan: es texto y no
        | píxeles —redibujarlo lo rompería—, y además es texto EJECUTABLE, con
        | <script> dentro si alguien quiere. Tampoco se acepta en ningún
        | subidor del panel; ver la lista blanca de cada colección.
        */
        'tipos' => ['image/jpeg', 'image/png', 'image/webp'],
    ],

    'pdf' => [

        /*
        | Ghostscript es lo único capaz de recomprimir un PDF de verdad (baja la
        | resolución de las imágenes incrustadas, que es de donde sale el peso
        | de un escaneo). NO es obligatorio: si no está instalado, el PDF se
        | guarda tal cual y queda constancia en el registro.
        |
        | Se prueban en orden. Los dos primeros son los nombres del binario en
        | Windows (64 y 32 bits); el tercero, el de Linux y macOS.
        */
        'binarios' => ['gswin64c', 'gswin32c', 'gs'],

        /*
        | Perfil de Ghostscript. 'ebook' apunta a 150 ppp: un documento sigue
        | leyéndose en pantalla y se imprime decente, y pesa una fracción.
        | 'screen' (72 ppp) es demasiado poco para algo que alguien va a
        | imprimir.
        */
        'perfil' => env('ARCHIVOS_PDF_PERFIL', 'ebook'),

        // Igual que en las imágenes: un PDF ya ligero no se toca.
        'minimo_kb' => (int) env('ARCHIVOS_PDF_MINIMO_KB', 800),
    ],

];
