<?php

namespace Ottosmops\OaiPmh\Tests;

use Orchestra\Testbench\TestCase as OrchestraTestCase;
use Ottosmops\OaiPmh\OaiPmhServiceProvider;

abstract class TestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app): array
    {
        return [OaiPmhServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.url', 'http://localhost');
    }
}
