<?php

declare(strict_types=1);

namespace Afea\Cms\Starter\Tests;

use Afea\Cms\Starter\AfeaFilamentCmsStarterServiceProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            AfeaFilamentCmsStarterServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
    }
}
