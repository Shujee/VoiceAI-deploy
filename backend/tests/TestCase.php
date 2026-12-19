<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    // The backend container sets DB_CONNECTION=pgsql for real, which beats
    // phpunit.xml's <env> values - without this, RefreshDatabase would wipe
    // the actual database.
    public function createApplication()
    {
        $app = parent::createApplication();

        if ($app['config']->get('database.default') !== 'sqlite' || $app['config']->get('database.connections.sqlite.database') !== ':memory:')
            throw new \RuntimeException('Tests must run on in-memory SQLite (see phpunit.xml).');

        return $app;
    }
}
