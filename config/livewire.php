<?php

/*
|--------------------------------------------------------------------------
| Livewire — solo se cambia UN número: la profundidad del texto con formato
|--------------------------------------------------------------------------
|
| Todo lo demás de Livewire sale de su propio archivo de configuración
| (vendor/livewire/livewire/config/livewire.php): Laravel junta los dos, y lo
| que no está aquí se queda con el valor de fábrica.
|
| ═════════════════════════════════════════════════════════════════════════
| POR QUÉ EXISTE ESTE ARCHIVO (2026-11-06)
| ═════════════════════════════════════════════════════════════════════════
| Al editar una ficha en el otro sitio de este servidor, el panel dio «Internal
| Server Error» (MaxNestingDepthExceededException):
|
|   data.cuerpo.content.12.content.0.content.0.content.0.text
|
| Es el texto de una LISTA dentro del editor de texto con formato: el editor
| guarda el cuerpo como un árbol (documento → lista → elemento → párrafo →
| texto), y un solo punto de lista ya son 11 niveles. Livewire 4 trae un tope
| de 10 para frenar peticiones maliciosas, así que cualquier cuerpo con una
| lista —en casos, publicaciones o productos— podía tumbar el guardado.
|
| 32 deja holgura para lo más hondo que permite la barra del editor (una
| lista dentro de otra, con un enlace: unos 16 niveles) y sigue siendo un
| tope: no se apaga la protección, solo se ajusta a lo que el panel usa.
|
| OJO: `payload` se sustituye ENTERO (Laravel junta la configuración solo en
| el primer nivel). Por eso van aquí también los otros tres valores, copiados
| tal cual de los de fábrica de Livewire 4.4.
*/

return [

    'payload' => [
        'max_size' => 1024 * 1024,   // 1 MB por petición (de fábrica)
        'max_nesting_depth' => 32,   // de fábrica: 10 — ver arriba
        'max_calls' => 50,           // de fábrica
        'max_components' => 200,     // de fábrica
    ],

    /*
     * LOS TEMPORALES DE LAS SUBIDAS, EN EL DISCO LOCAL (2026-11-30). El disco
     * `public` vive en la base (App\Archivos\DiscoEnLaBase): un temporal ahí
     * no tendría ruta en disco que comprimir (App\Archivos\Compresor) ni
     * dirección temporal para la vista previa. Aquí van a storage/app/private/
     * livewire-tmp y solo el archivo FINAL entra en la base. Como `payload`,
     * se escribe entero (lo demás, los valores de fábrica de Livewire 4).
     */
    'temporary_file_upload' => [
        'disk' => 'local',
        'rules' => null,
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => ['png', 'gif', 'bmp', 'svg', 'wav', 'mp4', 'mov', 'avi', 'wmv', 'mp3', 'm4a', 'jpg', 'jpeg', 'mpga', 'webp', 'wma'],
        'max_upload_time' => 5,
        'cleanup' => true,
    ],

];
