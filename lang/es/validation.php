<?php

/**
 * MENSAJES DE VALIDACIÓN EN CASTELLANO.
 *
 * ─────────────────────────────────────────────────────────────────────────
 * POR QUÉ EXISTE ESTE ARCHIVO, Y POR QUÉ TIENE CUATRO LÍNEAS Y NO CUATROCIENTAS
 * ─────────────────────────────────────────────────────────────────────────
 * No es una traducción del paquete de Laravel. Es el remedio de un fallo
 * concreto: al subir la imagen de un producto salía
 *
 *     «Error durante la subida, validation.uploaded»
 *
 * Ese texto es lo que Laravel imprime cuando NO ENCUENTRA el mensaje: en vez de
 * una frase, sale la clave. Y la clave no dice nada — ni cuál es el límite, ni
 * que lo haya, ni que el problema esté en el servidor y no en el archivo.
 *
 * La causa de aquel fallo está arreglada en App\Archivos\LimiteDeSubida, que
 * hace que el formulario prometa solo lo que la máquina admite. Esto es la
 * segunda red: si aun así un archivo se pierde por el camino —una subida
 * cortada, un `post_max_size` que nadie miró—, lo que se lee es una frase que
 * dice qué pasó y qué hacer.
 *
 * SOLO ESTÁN LAS CLAVES QUE ESTE PROYECTO PUEDE ENSEÑAR DE VERDAD. Un archivo
 * con las cien de Laravel a medio traducir es peor que no tenerlo: nadie sabe
 * cuáles están revisadas.
 */
return [

    /*
     * LA QUE MOTIVÓ EL ARCHIVO. Se dispara cuando PHP descarta el archivo antes
     * de que Laravel lo vea, y pasa sobre todo por tamaño: si pesa más que
     * `upload_max_filesize`, el envío llega vacío.
     *
     * Un PNG cruza ese límite mucho antes que el mismo dibujo en JPG, así que
     * el fallo parece cosa del formato. No lo es — es del peso.
     */
    'uploaded' => 'No se pudo subir :attribute. Casi siempre es porque pesa más de lo que admite el servidor: prueba con una versión más ligera, o guárdala en JPG en vez de PNG, que para una fotografía pesa bastante menos.',

    'max' => [
        'file' => ':attribute no puede pesar más de :max kilobytes.',
    ],

    'mimes' => ':attribute tiene que ser un archivo de tipo :values.',

    'mimetypes' => ':attribute tiene que ser un archivo de tipo :values.',

];
