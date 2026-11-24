<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * EL MOTOR DEL CONTENIDO EDITABLE: el mismo que el del otro sitio de este
 * servidor, en una sola migración porque este proyecto nace con él.
 *
 *   sitios               una fila: el sitio. Sitio::actual() la encuentra.
 *   versiones_contenido  dos por sitio: el BORRADOR (lo que ve la vista previa)
 *                        y la PUBLICADA (lo que ve el público).
 *   contenidos_sitio     un texto, un enlace o una imagen editada en el panel,
 *                        por versión. Sin fila = el valor de fábrica del blade.
 *
 * Son TABLAS DE CONTENIDO: viajan enteras en el .sql del servidor
 * (RespaldarContenido::TABLAS).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sitios', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre');
            $table->string('slug')->unique();
            $table->string('clave')->unique();
            $table->string('dominio')->nullable()->unique();
            $table->boolean('activo')->default(true);
            $table->json('ajustes')->nullable();
            $table->timestamps();
        });

        Schema::create('versiones_contenido', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sitio_id')->constrained('sitios')->cascadeOnDelete();
            $table->string('etiqueta')->nullable();
            $table->string('estado')->default('draft');
            $table->timestamps();

            $table->index(['sitio_id', 'estado']);
        });

        Schema::create('contenidos_sitio', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sitio_id')->constrained('sitios')->cascadeOnDelete();
            $table->foreignId('version_id')->constrained('versiones_contenido')->cascadeOnDelete();
            // varchar y no char: un char rellena con espacios y la clave
            // compuesta del editor dejaría de coincidir (lección del otro sitio).
            $table->string('locale', 5)->default('es');
            $table->string('clave');
            $table->text('valor')->nullable();
            $table->text('ruta_medio')->nullable();
            $table->timestamps();

            $table->unique(['version_id', 'locale', 'clave']);
            $table->index('clave');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contenidos_sitio');
        Schema::dropIfExists('versiones_contenido');
        Schema::dropIfExists('sitios');
    }
};
