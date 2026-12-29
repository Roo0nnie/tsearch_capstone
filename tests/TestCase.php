<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        // Some tests rebuild the database. Refuse to run against anything but the in-memory one.
        if ($app['config']->get('database.connections.'.$app['config']->get('database.default').'.database') !== ':memory:') {
            throw new RuntimeException('Tests must use the in-memory database. Run "php artisan config:clear" and check phpunit.xml.');
        }

        return $app;
    }
}
