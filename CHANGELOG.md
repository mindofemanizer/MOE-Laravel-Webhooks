# Changelog

Semua perubahan penting pada paket ini didokumentasikan di file ini.

Format mengikuti [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
dan proyek ini mematuhi [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.0] - 2026-12-23

### Added

- Model `WebhookEndpoint` (subscriber) & `WebhookDelivery` (log pengiriman).
- `WebhookManager` + facade `Webhook`: `dispatch()` membuat delivery untuk tiap
  endpoint aktif yang men-subscribe event, lalu mengantre pengirimannya.
- `SendWebhookJob`: pengiriman ter-queue dengan retry/backoff dari konfigurasi.
- `WebhookSigner`: tanda tangan HMAC-SHA256 ber-timestamp (`sign()`/`verify()`).
- Middleware `webhook.verify` untuk memverifikasi webhook yang diterima.
- Event `WebhookSucceeded` & `WebhookFailed`; auto-disable endpoint setelah N
  kegagalan beruntun (opsional).
- Perintah artisan `webhooks:retry` & `webhooks:prune`.
- Konfigurasi `config/moe-webhooks.php` dan migrasi tabel `webhook_*`.

[Unreleased]: https://github.com/mindofemanizer/MOE-Laravel-Webhooks/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/mindofemanizer/MOE-Laravel-Webhooks/releases/tag/v1.0.0
