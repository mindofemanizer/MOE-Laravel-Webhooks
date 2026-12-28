# MOE Laravel Webhooks

Webhook keluar untuk Laravel: daftar **endpoint** subscriber, payload ber-**tanda
tangan HMAC**, pengiriman **ter-queue** dengan **retry/backoff**, **log** pengiriman,
plus **middleware verifikasi** untuk webhook yang diterima. Dibuat untuk backend MOE
yang event-driven — pasangkan event domain kamu (mis. `OrderStatusChanged`) ke
`Webhook::dispatch()` dan paket ini mengurus sisanya.

- PHP 8.3+ · Laravel 11 / 12 / 13
- Signing **HMAC-SHA256** ber-timestamp (anti-replay)
- Pengiriman via **queue job** dengan percobaan ulang & backoff dari konfigurasi
- Auto-nonaktifkan endpoint setelah N kegagalan beruntun (opsional)
- Log tiap percobaan di `webhook_deliveries`; event `WebhookSucceeded` / `WebhookFailed`
- Middleware `webhook.verify` untuk memverifikasi webhook yang **masuk**

## Instalasi

```bash
composer require moe/laravel-webhooks
php artisan vendor:publish --tag=moe-webhooks-migrations
php artisan vendor:publish --tag=moe-webhooks-config   # opsional
php artisan migrate
```

Jalankan queue worker agar pengiriman diproses:

```bash
php artisan queue:work
```

## Mendaftarkan subscriber

```php
use Moe\Webhooks\Models\WebhookEndpoint;

WebhookEndpoint::create([
    'name' => 'ERP partner',
    'url' => 'https://partner.example.com/hooks/moe',
    'secret' => Str::random(40),       // dipakai menandatangani payload
    'events' => ['order.created', 'order.paid'], // null/[] = semua event
    'active' => true,
]);
```

## Mengirim webhook

```php
use Moe\Webhooks\Facades\Webhook;

// Panggil dari listener event domain kamu, controller, atau service:
Webhook::dispatch('order.paid', [
    'order_id' => $order->id,
    'total' => $order->total,
]);
```

`dispatch()` membuat satu `WebhookDelivery` untuk tiap endpoint aktif yang
men-subscribe event tersebut, lalu mengantrekan pengirimannya. Setiap request membawa
header:

| Header | Isi |
| ------ | --- |
| `X-Webhook-Signature` | `t=<timestamp>,v1=<hmac-sha256>` |
| `X-Webhook-Event` | nama event |
| `X-Webhook-Id` | UUID delivery (untuk idempotensi di sisi penerima) |

Body berbentuk JSON: `{ "id", "event", "timestamp", "data" }`.

### Contoh menghubungkan ke event domain

```php
// EventServiceProvider / listener
Event::listen(OrderPaid::class, function (OrderPaid $e) {
    Webhook::dispatch('order.paid', ['order_id' => $e->order->id]);
});
```

## Menerima & memverifikasi webhook

Untuk endpoint yang **menerima** webhook (mis. dari aplikasi MOE lain), lindungi
route-nya dengan middleware `webhook.verify`:

```php
Route::post('/hooks/incoming', IncomingController::class)
    ->middleware('webhook.verify');            // pakai config receiving.secret
// atau secret eksplisit:
Route::post('/hooks/partner', ...)->middleware('webhook.verify:my-shared-secret');
```

Middleware memverifikasi tanda tangan **dan** toleransi timestamp; gagal → `401`.

Verifikasi manual juga tersedia:

```php
use Moe\Webhooks\WebhookSigner;

$ok = app(WebhookSigner::class)->verify(
    $request->getContent(),
    $request->header('X-Webhook-Signature'),
    $secret,
    tolerance: 300,
);
```

## Konfigurasi

Lihat `config/moe-webhooks.php`:

- `queue.sync` — kirim langsung tanpa worker (default `false`)
- `http.timeout` / `connect_timeout` / `verify_ssl`
- `retries.tries` / `retries.backoff` — jumlah & jeda percobaan ulang
- `signature.header` / `tolerance` — nama header & toleransi anti-replay
- `auto_disable_after` — nonaktifkan endpoint setelah N gagal beruntun (`null` = mati)
- `prune_after_days` — umur maksimum log sebelum boleh dibersihkan

## Perintah artisan

```bash
php artisan webhooks:retry {delivery}   # kirim ulang satu delivery (id/uuid)
php artisan webhooks:retry --failed     # kirim ulang semua yang gagal
php artisan webhooks:prune --days=30    # bersihkan log lama
```

## Testing

```bash
composer test
composer analyse   # PHPStan level 5 (Larastan)
```

## Lisensi

MIT © MindOfEmanizer
