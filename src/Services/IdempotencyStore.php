<?php

declare(strict_types=1);

namespace Ozdal97\LaravelIdempotency\Services;

use Illuminate\Support\Facades\Cache;

/**
 * Idempotency cache işlemlerini yönetir
 */
final readonly class IdempotencyStore
{
    public function __construct(
        private string $prefix,
    ) {
    }

    /**
     * Cache key oluşturur
     * 
     * @param string $idempotencyKey İstemciden gelen idempotency key
     * @param string $bodyHash Request body'nin hash'i
     * @return string
     */
    public function buildKey(string $idempotencyKey, string $bodyHash): string
    {
        return sprintf(
            '%s:%s:%s',
            $this->prefix,
            $idempotencyKey,
            $bodyHash
        );
    }

    /**
     * Cache'den veri alır
     * 
     * @param string $key
     * @return array<string, mixed>|null
     */
    public function get(string $key): ?array
    {
        $value = Cache::get($key);
        
        return is_array($value) ? $value : null;
    }

    /**
     * Cache'e veri yazar
     * 
     * @param string $key
     * @param array<string, mixed> $value
     * @param int $ttl Saniye cinsinden TTL
     * @return void
     */
    public function put(string $key, array $value, int $ttl): void
    {
        Cache::put($key, $value, $ttl);
    }

    /**
     * Request body'den hash oluşturur
     * 
     * @param string $body
     * @return string
     */
    public function hashBody(string $body): string
    {
        return sha1($body);
    }
}

