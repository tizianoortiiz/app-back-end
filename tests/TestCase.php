<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Se ejecuta antes de que RefreshDatabase toque la base. Solo se permite SQLite en memoria
     * o una base cuyo nombre termine en "_test", para no borrar nunca la de desarrollo
     * (por ejemplo, si quedó la configuración cacheada con config:cache).
     */
    protected function setUpTraits()
    {
        $connection = config('database.default');
        $database = (string) config("database.connections.$connection.database");

        if ($database !== ':memory:' && ! str_ends_with($database, '_test')) {
            throw new RuntimeException("Pruebas canceladas: la base '$database' no es de testing. Ejecutá 'php artisan config:clear' y revisá phpunit.xml.");
        }

        return parent::setUpTraits();
    }
}
