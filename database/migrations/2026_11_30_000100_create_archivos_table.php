<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * LOS ARCHIVOS DEL SITIO, DENTRO DE LA BASE (2026-11-30).
 *
 * Todo lo que se sube en el panel (imágenes del carrusel, portadas, figuras y
 * PDF de las noticias, la imagen para compartir) vive aquí y no en una
 * carpeta: la base es compartida entre la laptop y el servidor de pruebas
 * (el mismo PostgreSQL), y así una imagen subida en uno se ve al
 * momento en el otro, sin git ni .zip de por medio.
 *
 * Es el disco `public` de Laravel (config/filesystems.php, driver `base`,
 * App\Archivos\DiscoEnLaBase): el panel, medialibrary y las vistas no saben
 * que no es una carpeta. Se sirve por /media/{ruta} (App\Http\Controllers\
 * MedioController).
 *
 *   ruta       la ruta DENTRO del disco, la misma que antes era un archivo en
 *              public/media (`carrusel/foto.jpg`, `9/portada.jpg`).
 *   contenido  el archivo en base64 (texto): viaja igual en el respaldo
 *              (contenido.json) y en el .sql, sin binarios que escapar.
 *   tipo/peso  el tipo MIME y el tamaño real, para servirlo sin leerlo entero.
 *
 * Es CONTENIDO (RespaldarContenido::TABLAS): viaja en el respaldo y en el .sql.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archivos', function (Blueprint $table) {
            $table->id();
            $table->string('ruta', 500)->unique();
            $table->string('tipo', 150)->default('application/octet-stream');
            $table->bigInteger('peso')->default(0);
            $table->timestamps();
            $table->longText('contenido');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archivos');
    }
};
