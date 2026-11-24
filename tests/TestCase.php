<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    /**
     * Las pruebas NUNCA escriben en el public/media de verdad (la carpeta que
     * viaja en git): el disco público va a una carpeta temporal.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public', [
            'url' => '/media',
            'visibility' => 'public',
        ]);
    }
}
