<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/**
 * EL DISCO PÚBLICO NO SE FINGE (2026-12-01). Antes las pruebas lo cambiaban
 * por una carpeta temporal (Storage::fake) para no escribir en public/media.
 * Desde el 2026-11-30 ese disco es la tabla `archivos` (App\Archivos\
 * DiscoEnLaBase), y en las pruebas esa tabla está en la base LOCAL de
 * pruebas (phpunit.xml), que RefreshDatabase deshace al final de cada una:
 * nunca toca la base compartida. Fingirlo escondía justo lo que hay que
 * probar.
 */
abstract class TestCase extends BaseTestCase
{
    //
}
