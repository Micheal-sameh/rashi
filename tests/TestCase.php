<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        // Safety net: tests wipe the database (RefreshDatabase), so never run against a real one.
        $database = config('database.connections.'.config('database.default').'.database');
        if ($database !== 'rashi_testing' && $database !== ':memory:') {
            throw new \RuntimeException("Refusing to run tests against database [{$database}].");
        }
    }
}
