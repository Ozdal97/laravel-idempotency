<?php

declare(strict_types=1);

use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use Ozdal97\LaravelIdempotency\Support\ResponseSerializer;

test('response serialize ve deserialize edilebilir', function () {
    $serializer = new ResponseSerializer();
    
    $originalResponse = new JsonResponse(
        ['message' => 'Test mesajı', 'data' => ['id' => 123]],
        201,
        ['X-Custom-Header' => 'custom-value']
    );

    // Serialize
    $serialized = $serializer->serialize($originalResponse);
    
    expect($serialized)->toBeArray()
        ->and($serialized)->toHaveKeys(['content', 'status', 'headers'])
        ->and($serialized['status'])->toBe(201)
        ->and($serialized['content'])->toContain('Test mesajı');

    // Deserialize
    $deserializedResponse = $serializer->deserialize($serialized);
    
    expect($deserializedResponse)->toBeInstanceOf(Response::class)
        ->and($deserializedResponse->getStatusCode())->toBe(201)
        ->and($deserializedResponse->getContent())->toBe($originalResponse->getContent())
        ->and($deserializedResponse->headers->get('X-Idempotency-Cached'))->toBe('true');
});

test('html response serialize edilebilir', function () {
    $serializer = new ResponseSerializer();
    
    $htmlContent = '<html><body>Test HTML</body></html>';
    $originalResponse = new Response($htmlContent, 200);

    $serialized = $serializer->serialize($originalResponse);
    
    expect($serialized['content'])->toBe($htmlContent)
        ->and($serialized['status'])->toBe(200);

    $deserializedResponse = $serializer->deserialize($serialized);
    
    expect($deserializedResponse->getContent())->toBe($htmlContent);
});

