<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        // Impide usar dulce_orders o enviar correos reales desde las pruebas.
        foreach (['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'DB_URL' => '', 'MAIL_MAILER' => 'array'] as $nombre => $valor) {
            putenv("{$nombre}={$valor}");
            $_ENV[$nombre] = $valor;
            $_SERVER[$nombre] = $valor;
        }

        if (getenv('DB_CONNECTION') !== 'sqlite' || getenv('DB_DATABASE') !== ':memory:') {
            throw new \RuntimeException('La suite de Orders solo puede ejecutarse con SQLite en memoria.');
        }

        parent::setUp();
    }
}
