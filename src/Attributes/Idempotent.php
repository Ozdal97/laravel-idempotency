<?php

declare(strict_types=1);

namespace Ozdal97\LaravelIdempotency\Attributes;

use Attribute;

/**
 * Idempotent attribute - Controller metodlarına idempotency davranışı ekler
 * 
 * Kullanım:
 * #[Idempotent(ttl: 600)]
 * public function store(Request $request) { ... }
 */
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class Idempotent
{
    /**
     * @param int|null $ttl Cache TTL saniye cinsinden (null ise config'den alınır)
     */
    public function __construct(
        public ?int $ttl = null,
    ) {
    }
}

