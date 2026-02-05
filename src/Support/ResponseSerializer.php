<?php

declare(strict_types=1);

namespace Ozdal97\LaravelIdempotency\Support;

use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;

/**
 * HTTP Response'ları serialize/deserialize eder
 */
final readonly class ResponseSerializer
{
    /**
     * Response'u cache'lenebilir formata dönüştürür
     * 
     * @param Response|JsonResponse $response
     * @return array{content: string, status: int, headers: array<string, array<string>>}
     */
    public function serialize(Response|JsonResponse $response): array
    {
        return [
            'content' => $response->getContent(),
            'status' => $response->getStatusCode(),
            'headers' => $response->headers->all(),
        ];
    }

    /**
     * Serialize edilmiş veriyi Response'a dönüştürür
     * 
     * @param array{content: string, status: int, headers: array<string, array<string>>} $data
     * @return Response
     */
    public function deserialize(array $data): Response
    {
        $response = new Response(
            $data['content'],
            $data['status']
        );

        foreach ($data['headers'] as $key => $values) {
            $response->headers->set($key, $values);
        }

        // Cache'den geldiğini belirten header ekle
        $response->headers->set('X-Idempotency-Cached', 'true');

        return $response;
    }
}

