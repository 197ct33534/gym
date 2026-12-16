<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $driver = config('database.default');
        $database = config("database.connections.{$driver}.database");

        if (! $app->environment('testing')
            || config("database.connections.{$driver}.url")
            || ! in_array([$driver, $database], [['sqlite', ':memory:'], ['mysql', 'fit90_test']], true)) {
            throw new RuntimeException('Tests require SQLite in memory or the isolated fit90_test database.');
        }

        return $app;
    }
}
