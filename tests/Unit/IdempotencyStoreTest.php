<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Ozdal97\LaravelIdempotency\Services\IdempotencyStore;

test('cache key doğru formatta oluşturulur', function () {
    $store = new IdempotencyStore('test-prefix');
    
    $key = $store->buildKey('my-key-123', 'abc123hash');
    
    expect($key)->toBe('test-prefix:my-key-123:abc123hash');
});

test('body hash sha1 ile oluşturulur', function () {
    $store = new IdempotencyStore('test-prefix');
    
    $body = '{"product_id":1,"quantity":2}';
    $hash = $store->hashBody($body);
    
    expect($hash)->toBe(sha1($body))
        ->and($hash)->toHaveLength(40); // SHA1 hash uzunluğu
});

test('cache put ve get işlemleri çalışır', function () {
    Cache::shouldReceive('put')
        ->once()
        ->with('test-key', ['data' => 'test'], 600);
    
    Cache::shouldReceive('get')
        ->once()
        ->with('test-key')
        ->andReturn(['data' => 'test']);
    
    $store = new IdempotencyStore('prefix');
    
    $store->put('test-key', ['data' => 'test'], 600);
    $result = $store->get('test-key');
    
    expect($result)->toBe(['data' => 'test']);
});

test('cache miss durumunda null döner', function () {
    Cache::shouldReceive('get')
        ->once()
        ->with('non-existent-key')
        ->andReturn(null);
    
    $store = new IdempotencyStore('prefix');
    $result = $store->get('non-existent-key');
    
    expect($result)->toBeNull();
});

