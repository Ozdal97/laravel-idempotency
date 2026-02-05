<?php

declare(strict_types=1);

namespace Ozdal97\LaravelIdempotency\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Ozdal97\LaravelIdempotency\IdempotencyServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            IdempotencyServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        // Cache driver olarak array kullan (test için)
        $app['config']->set('cache.default', 'array');
        
        // Idempotency config
        $app['config']->set('idempotency.header_name', 'Idempotency-Key');
        $app['config']->set('idempotency.default_ttl', 3600);
        $app['config']->set('idempotency.cache_prefix', 'idempotency');
    }
}

