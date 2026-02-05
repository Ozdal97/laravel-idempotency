# Laravel Idempotency

Laravel için production-grade idempotency paketi. PHP Attribute tabanlı, Redis destekli.

## Özellikler

- ✅ PHP 8.5+ Attribute desteği
- ✅ Laravel 12+ uyumlu
- ✅ Redis cache desteği
- ✅ Otomatik middleware kaydı
- ✅ Reflection tabanlı attribute tespiti
- ✅ Tam tip güvenliği (strict types)
- ✅ Pest test coverage
- ✅ PSR-4 autoloading
- ✅ Packagist hazır

## Kurulum

```bash
composer require ozdal97/laravel-idempotency
```

Config dosyasını yayınlayın:

```bash
php artisan vendor:publish --tag=idempotency-config
```

## Kullanım

Controller metodunuza `#[Idempotent]` attribute'unu ekleyin:

```php
use Ozdal97\LaravelIdempotency\Attributes\Idempotent;
use Illuminate\Http\Request;

class OrderController
{
    #[Idempotent(ttl: 600)]
    public function store(Request $request)
    {
        // Sipariş oluşturma logic
        return response()->json(['order_id' => 123], 201);
    }
}
```

İstemci tarafından `Idempotency-Key` header'ı gönderilmelidir:

```bash
curl -X POST https://api.example.com/orders \
  -H "Idempotency-Key: unique-key-123" \
  -H "Content-Type: application/json" \
  -d '{"product_id": 1, "quantity": 2}'
```

## Nasıl Çalışır?

1. Middleware otomatik olarak `api` grubuna eklenir
2. POST/PUT/PATCH isteklerinde controller metodunu reflection ile kontrol eder
3. `#[Idempotent]` attribute'u varsa devreye girer
4. `Idempotency-Key` header + request body hash'i ile cache key oluşturur
5. Cache'de varsa direkt response döner
6. Yoksa controller çalışır ve response cache'lenir

## Konfigürasyon

`config/idempotency.php`:

```php
return [
    'header_name' => 'Idempotency-Key',
    'default_ttl' => 3600, // saniye
    'cache_prefix' => 'idempotency',
];
```

## Test

```bash
composer test
```

## Lisans

MIT

