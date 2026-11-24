<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * NOTICIAS Y ACTIVIDADES (panel → Noticias y actividades).
 *
 * En el código se llaman «publicaciones», como en el otro sitio de este
 * servidor, porque es el mismo motor: ficha con dirección propia
 * (/noticias/{slug}), enlace corto, cuerpo con imágenes y botones, borrador y
 * publicada. El TIPO dice qué es cada una (Noticia, Encuentro comunitario,
 * Jornada informativa…) y se edita en el panel (tipos_publicacion).
 *
 *   fecha_actividad  y  lugar   solo para las ACTIVIDADES: cuándo y en qué
 *                               localidad. Vacíos en una noticia.
 *
 * `media` es la tabla de spatie/laravel-medialibrary: la portada y los PDF de
 * cada ficha. Las tres son TABLAS DE CONTENIDO.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipos_publicacion', function (Blueprint $table): void {
            $table->id();
            $table->string('clave')->unique();
            $table->string('nombre');
            $table->integer('orden')->default(0);
            $table->timestamps();
        });

        Schema::create('publicaciones', function (Blueprint $table): void {
            $table->id();
            $table->string('titulo');
            $table->string('slug')->unique();
            $table->json('slugs_anteriores')->nullable();
            $table->string('atajo', 80)->nullable()->unique();
            $table->string('titulo_seo', 120)->nullable();
            $table->text('resumen');
            $table->longText('cuerpo')->nullable();
            $table->string('tipo')->default('noticia');
            $table->timestamp('fecha_actividad')->nullable();
            $table->string('lugar', 160)->nullable();
            $table->string('estado')->default('borrador');
            $table->timestamp('publicada_en')->nullable();
            $table->foreignId('creado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('estado');
            $table->index('tipo');
            $table->index('publicada_en');
        });

        Schema::create('media', function (Blueprint $table) {
            $table->id();

            $table->morphs('model');
            $table->uuid()->nullable()->unique();
            $table->string('collection_name');
            $table->string('name');
            $table->string('file_name');
            $table->string('mime_type')->nullable();
            $table->string('disk');
            $table->string('conversions_disk')->nullable();
            $table->unsignedBigInteger('size');
            $table->json('manipulations');
            $table->json('custom_properties');
            $table->json('generated_conversions');
            $table->json('responsive_images');
            $table->unsignedInteger('order_column')->nullable()->index();

            $table->nullableTimestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
        Schema::dropIfExists('publicaciones');
        Schema::dropIfExists('tipos_publicacion');
    }
};
