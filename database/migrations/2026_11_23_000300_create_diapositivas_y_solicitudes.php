<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Dos tablas propias de este sitio.
 *
 * DIAPOSITIVAS — el carrusel de imágenes entre la portada y «Un espacio abierto
 * para nuestra gente» (panel → Carrusel). TABLA DE CONTENIDO.
 *
 *   imagen          ruta en el disco público (public/media/carrusel/… o, si se
 *                   subió en el servidor, public/media/servidor/carrusel/…)
 *   titulo          sale sobre la imagen
 *   descripcion     sale al ABRIR la imagen (ventana a pantalla completa)
 *   destino_tipo    a dónde lleva el botón de la imagen abierta:
 *                     ninguno | seccion | noticia | url
 *   destino_valor   el ancla de la sección, el id de la noticia o la dirección
 *
 * SOLICITUDES — lo que llega por el formulario «Queremos escucharte» (panel →
 * Solicitudes). TABLA DEL SERVIDOR y con DATOS PERSONALES DE TERCEROS: nunca
 * viaja en git ni en el .sql del servidor, que solo la crea si falta. Se borra
 * sola a los SOLICITUDES_MESES (sitio:depurar-solicitudes).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diapositivas', function (Blueprint $table): void {
            $table->id();
            $table->string('titulo', 160);
            $table->text('descripcion')->nullable();
            $table->string('imagen');
            $table->string('texto_alternativo', 200)->nullable();
            $table->string('destino_tipo', 20)->default('ninguno');
            $table->string('destino_valor', 500)->nullable();
            $table->string('destino_rotulo', 80)->nullable();
            $table->boolean('nueva_pestana')->default(false);
            $table->boolean('activa')->default(true);
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();

            $table->index(['activa', 'orden']);
        });

        Schema::create('solicitudes', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 160);
            $table->string('localidad', 160);
            $table->string('telefono', 40);
            $table->string('tema', 80);
            $table->text('descripcion');
            $table->timestamp('atendida_en')->nullable();
            $table->text('notas')->nullable();
            $table->timestamp('consentimiento_en')->nullable();
            $table->string('aviso_version', 20)->nullable();
            $table->timestamps();

            $table->index('created_at');
            $table->index('atendida_en');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes');
        Schema::dropIfExists('diapositivas');
    }
};
