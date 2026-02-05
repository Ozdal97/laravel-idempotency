<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Ozdal97\LaravelIdempotency\Attributes\Idempotent;
use Ozdal97\LaravelIdempotency\Exceptions\MissingIdempotencyKeyException;

beforeEach(function () {
    // Test controller'ı route'a bağla
    Route::middleware('api')->post('/test-order', [TestOrderController::class, 'store']);
    Route::middleware('api')->post('/test-without-attribute', [TestOrderController::class, 'storeWithoutAttribute']);
});

test('aynı key ve aynı body ile controller sadece bir kez çalışır', function () {
    $idempotencyKey = 'test-key-123';
    $requestBody = ['product_id' => 1, 'quantity' => 2];

    // İlk istek - controller çalışmalı
    $response1 = $this->postJson('/test-order', $requestBody, [
        'Idempotency-Key' => $idempotencyKey,
    ]);

    $response1->assertStatus(201);
    $response1->assertJson(['order_id' => 'ORDER-1']);
    expect($response1->headers->get('X-Idempotency-Cached'))->toBeNull();

    // İkinci istek - aynı key, aynı body - cache'den dönmeli
    $response2 = $this->postJson('/test-order', $requestBody, [
        'Idempotency-Key' => $idempotencyKey,
    ]);

    $response2->assertStatus(201);
    $response2->assertJson(['order_id' => 'ORDER-1']);
    expect($response2->headers->get('X-Idempotency-Cached'))->toBe('true');
});

test('aynı key farklı body ile controller tekrar çalışır', function () {
    $idempotencyKey = 'test-key-456';
    
    // İlk istek
    $response1 = $this->postJson('/test-order', ['product_id' => 1, 'quantity' => 2], [
        'Idempotency-Key' => $idempotencyKey,
    ]);

    $response1->assertStatus(201);
    $response1->assertJson(['order_id' => 'ORDER-1']);

    // İkinci istek - aynı key ama farklı body
    $response2 = $this->postJson('/test-order', ['product_id' => 2, 'quantity' => 5], [
        'Idempotency-Key' => $idempotencyKey,
    ]);

    $response2->assertStatus(201);
    $response2->assertJson(['order_id' => 'ORDER-2']);
    expect($response2->headers->get('X-Idempotency-Cached'))->toBeNull();
});

test('idempotency key eksik olduğunda exception fırlatır', function () {
    $this->withoutExceptionHandling();
    
    $this->expectException(MissingIdempotencyKeyException::class);
    
    $this->postJson('/test-order', ['product_id' => 1, 'quantity' => 2]);
});

test('attribute olmayan metodlarda idempotency çalışmaz', function () {
    // Header olmadan istek gönder - exception fırlatmamalı
    $response = $this->postJson('/test-without-attribute', ['data' => 'test']);
    
    $response->assertStatus(200);
    $response->assertJson(['success' => true]);
});

test('GET isteklerinde idempotency çalışmaz', function () {
    Route::middleware('api')->get('/test-get', function () {
        return response()->json(['message' => 'GET request']);
    });

    // Header olmadan GET isteği - exception fırlatmamalı
    $response = $this->getJson('/test-get');
    
    $response->assertStatus(200);
});

test('custom TTL attribute üzerinden ayarlanabilir', function () {
    Route::middleware('api')->post('/test-custom-ttl', [TestOrderController::class, 'storeWithCustomTtl']);
    
    $response = $this->postJson('/test-custom-ttl', ['product_id' => 1], [
        'Idempotency-Key' => 'custom-ttl-key',
    ]);

    $response->assertStatus(201);
    
    // Cache'de olduğunu doğrula
    $response2 = $this->postJson('/test-custom-ttl', ['product_id' => 1], [
        'Idempotency-Key' => 'custom-ttl-key',
    ]);
    
    expect($response2->headers->get('X-Idempotency-Cached'))->toBe('true');
});

// Test için basit controller sınıfı
class TestOrderController
{
    private static int $orderCounter = 0;

    #[Idempotent(ttl: 600)]
    public function store(Request $request)
    {
        self::$orderCounter++;
        
        return response()->json([
            'order_id' => 'ORDER-' . self::$orderCounter,
            'product_id' => $request->input('product_id'),
            'quantity' => $request->input('quantity'),
        ], 201);
    }

    public function storeWithoutAttribute(Request $request)
    {
        return response()->json(['success' => true]);
    }

    #[Idempotent(ttl: 300)]
    public function storeWithCustomTtl(Request $request)
    {
        return response()->json([
            'order_id' => 'CUSTOM-ORDER',
            'product_id' => $request->input('product_id'),
        ], 201);
    }
}

