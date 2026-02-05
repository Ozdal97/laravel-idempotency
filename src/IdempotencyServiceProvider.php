<?php

declare(strict_types=1);

namespace Ozdal97\LaravelIdempotency;

use Illuminate\Support\ServiceProvider;
use Illuminate\Routing\Router;
use Ozdal97\LaravelIdempotency\Middleware\IdempotencyMiddleware;
use Ozdal97\LaravelIdempotency\Services\IdempotencyStore;
use Ozdal97\LaravelIdempotency\Support\ResponseSerializer;

/**
 * Idempotency Service Provider
 */
final class IdempotencyServiceProvider extends ServiceProvider
{
    /**
     * Register services
     */
    public function register(): void
    {
        // Config dosyasını merge et
        $this->mergeConfigFrom(
            __DIR__ . '/../config/idempotency.php',
            'idempotency'
        );

        // ResponseSerializer'ı singleton olarak kaydet
        $this->app->singleton(ResponseSerializer::class, function () {
            return new ResponseSerializer();
        });

        // IdempotencyStore'u singleton olarak kaydet
        $this->app->singleton(IdempotencyStore::class, function ($app) {
            return new IdempotencyStore(
                prefix: $app['config']->get('idempotency.cache_prefix', 'idempotency')
            );
        });

        // Middleware'i kaydet
        $this->app->singleton(IdempotencyMiddleware::class, function ($app) {
            return new IdempotencyMiddleware(
                store: $app->make(IdempotencyStore::class),
                serializer: $app->make(ResponseSerializer::class),
                headerName: $app['config']->get('idempotency.header_name', 'Idempotency-Key'),
                defaultTtl: $app['config']->get('idempotency.default_ttl', 3600),
            );
        });
    }

    /**
     * Bootstrap services
     */
    public function boot(): void
    {
        // Config dosyasını publish et
        $this->publishes([
            __DIR__ . '/../config/idempotency.php' => config_path('idempotency.php'),
        ], 'idempotency-config');

        // Middleware'i api grubuna otomatik ekle
        $router = $this->app->make(Router::class);
        $router->pushMiddlewareToGroup('api', IdempotencyMiddleware::class);
    }
}

