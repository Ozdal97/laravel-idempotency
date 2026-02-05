<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Idempotency Header Adı
    |--------------------------------------------------------------------------
    |
    | İstemcilerin idempotency key göndermek için kullanacağı HTTP header adı.
    | Varsayılan: "Idempotency-Key"
    |
    */
    'header_name' => env('IDEMPOTENCY_HEADER_NAME', 'Idempotency-Key'),

    /*
    |--------------------------------------------------------------------------
    | Varsayılan TTL (Saniye)
    |--------------------------------------------------------------------------
    |
    | Cache'lenen response'ların varsayılan yaşam süresi (saniye cinsinden).
    | Attribute'da TTL belirtilmezse bu değer kullanılır.
    | Varsayılan: 3600 (1 saat)
    |
    */
    'default_ttl' => env('IDEMPOTENCY_DEFAULT_TTL', 3600),

    /*
    |--------------------------------------------------------------------------
    | Cache Prefix
    |--------------------------------------------------------------------------
    |
    | Redis'te oluşturulan cache key'lerinin öneki.
    | Varsayılan: "idempotency"
    |
    */
    'cache_prefix' => env('IDEMPOTENCY_CACHE_PREFIX', 'idempotency'),
];

