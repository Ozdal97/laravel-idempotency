<?php

declare(strict_types=1);

namespace Ozdal97\LaravelIdempotency\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use ReflectionClass;
use ReflectionMethod;
use Ozdal97\LaravelIdempotency\Attributes\Idempotent;
use Ozdal97\LaravelIdempotency\Exceptions\MissingIdempotencyKeyException;
use Ozdal97\LaravelIdempotency\Services\IdempotencyStore;
use Ozdal97\LaravelIdempotency\Support\ResponseSerializer;

/**
 * Idempotency middleware - Attribute'a sahip metodları otomatik tespit eder
 */
final readonly class IdempotencyMiddleware
{
    public function __construct(
        private IdempotencyStore $store,
        private ResponseSerializer $serializer,
        private string $headerName,
        private int $defaultTtl,
    ) {
    }

    /**
     * Request'i işler
     * 
     * @param Request $request
     * @param Closure $next
     * @return Response|JsonResponse
     * @throws MissingIdempotencyKeyException
     */
    public function handle(Request $request, Closure $next): Response|JsonResponse
    {
        // Sadece POST, PUT, PATCH metodlarında çalış
        if (!in_array($request->method(), ['POST', 'PUT', 'PATCH'])) {
            return $next($request);
        }

        // Route'dan controller ve metod bilgisini al
        $route = $request->route();
        if (!$route) {
            return $next($request);
        }

        $action = $route->getAction('uses');
        if (!is_string($action) && !is_array($action)) {
            return $next($request);
        }

        // Controller ve metod adını parse et
        [$controller, $method] = $this->parseAction($action);
        if (!$controller || !$method) {
            return $next($request);
        }

        // Reflection ile attribute'u kontrol et
        $attribute = $this->getIdempotentAttribute($controller, $method);
        if (!$attribute) {
            return $next($request);
        }

        // Idempotency-Key header'ını kontrol et
        $idempotencyKey = $request->header($this->headerName);
        if (!$idempotencyKey) {
            throw new MissingIdempotencyKeyException($this->headerName);
        }

        // Request body hash'ini oluştur
        $bodyHash = $this->store->hashBody($request->getContent());
        
        // Cache key'i oluştur
        $cacheKey = $this->store->buildKey($idempotencyKey, $bodyHash);

        // Cache'de var mı kontrol et
        $cached = $this->store->get($cacheKey);
        if ($cached !== null) {
            return $this->serializer->deserialize($cached);
        }

        // Request'i işle
        $response = $next($request);

        // Response'u cache'le
        if ($response instanceof Response || $response instanceof JsonResponse) {
            $ttl = $attribute->ttl ?? $this->defaultTtl;
            $serialized = $this->serializer->serialize($response);
            $this->store->put($cacheKey, $serialized, $ttl);
        }

        return $response;
    }

    /**
     * Action string'ini parse eder
     * 
     * @param string|array<int, mixed> $action
     * @return array{0: string|null, 1: string|null}
     */
    private function parseAction(string|array $action): array
    {
        if (is_array($action)) {
            $controller = is_object($action[0]) ? get_class($action[0]) : $action[0];
            $method = $action[1] ?? null;
            return [is_string($controller) ? $controller : null, is_string($method) ? $method : null];
        }

        if (str_contains($action, '@')) {
            $parts = explode('@', $action);
            return [$parts[0], $parts[1] ?? null];
        }

        return [null, null];
    }

    /**
     * Controller metodundan Idempotent attribute'unu alır
     * 
     * @param string $controller
     * @param string $method
     * @return Idempotent|null
     */
    private function getIdempotentAttribute(string $controller, string $method): ?Idempotent
    {
        try {
            $reflection = new ReflectionClass($controller);
            
            if (!$reflection->hasMethod($method)) {
                return null;
            }

            $methodReflection = $reflection->getMethod($method);
            $attributes = $methodReflection->getAttributes(Idempotent::class);

            if (empty($attributes)) {
                return null;
            }

            return $attributes[0]->newInstance();
        } catch (\ReflectionException) {
            return null;
        }
    }
}

