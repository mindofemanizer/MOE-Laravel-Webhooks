<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Koneksi database
    |--------------------------------------------------------------------------
    */
    'connection' => env('MOE_WEBHOOKS_CONNECTION'),

    /*
    |--------------------------------------------------------------------------
    | Antrian pengiriman
    |--------------------------------------------------------------------------
    | Pengiriman webhook dijalankan lewat queue job. Set `sync` = true untuk
    | mengirim langsung (berguna di test atau aplikasi tanpa worker).
    */
    'queue' => [
        'sync' => (bool) env('MOE_WEBHOOKS_SYNC', false),
        'connection' => env('MOE_WEBHOOKS_QUEUE_CONNECTION'),
        'queue' => env('MOE_WEBHOOKS_QUEUE', 'default'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Klien HTTP
    |--------------------------------------------------------------------------
    */
    'http' => [
        'timeout' => (int) env('MOE_WEBHOOKS_TIMEOUT', 10),
        'connect_timeout' => (int) env('MOE_WEBHOOKS_CONNECT_TIMEOUT', 5),
        'verify_ssl' => (bool) env('MOE_WEBHOOKS_VERIFY_SSL', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Percobaan ulang (retry)
    |--------------------------------------------------------------------------
    | `tries` = jumlah maksimum percobaan; `backoff` = jeda detik antar-percobaan
    | (indeks ke-i dipakai untuk percobaan ke-(i+1); nilai terakhir dipakai untuk
    | sisanya).
    */
    'retries' => [
        'tries' => (int) env('MOE_WEBHOOKS_TRIES', 3),
        'backoff' => [10, 60, 300],
    ],

    /*
    |--------------------------------------------------------------------------
    | Tanda tangan
    |--------------------------------------------------------------------------
    | Header tanda tangan dan toleransi timestamp (detik) untuk verifikasi di
    | sisi penerima.
    */
    'signature' => [
        'header' => env('MOE_WEBHOOKS_SIGNATURE_HEADER', 'X-Webhook-Signature'),
        'event_header' => env('MOE_WEBHOOKS_EVENT_HEADER', 'X-Webhook-Event'),
        'id_header' => env('MOE_WEBHOOKS_ID_HEADER', 'X-Webhook-Id'),
        'tolerance' => (int) env('MOE_WEBHOOKS_TOLERANCE', 300),
    ],

    /*
    |--------------------------------------------------------------------------
    | Nonaktifkan endpoint otomatis
    |--------------------------------------------------------------------------
    | Bila diisi angka, endpoint dinonaktifkan setelah sekian kegagalan beruntun.
    | Set null untuk menonaktifkan perilaku ini.
    */
    'auto_disable_after' => env('MOE_WEBHOOKS_AUTO_DISABLE_AFTER') !== null
        ? (int) env('MOE_WEBHOOKS_AUTO_DISABLE_AFTER')
        : null,

    /*
    |--------------------------------------------------------------------------
    | Batas penyimpanan body respons
    |--------------------------------------------------------------------------
    */
    'max_response_bytes' => (int) env('MOE_WEBHOOKS_MAX_RESPONSE_BYTES', 64 * 1024),

    /*
    |--------------------------------------------------------------------------
    | Pembersihan log pengiriman
    |--------------------------------------------------------------------------
    | Umur maksimum record pengiriman (hari) sebelum boleh dibersihkan oleh
    | perintah `webhooks:prune`.
    */
    'prune_after_days' => (int) env('MOE_WEBHOOKS_PRUNE_AFTER_DAYS', 30),

    /*
    |--------------------------------------------------------------------------
    | Verifikasi webhook masuk (opsional)
    |--------------------------------------------------------------------------
    | Secret yang dipakai middleware `webhook.verify` untuk memeriksa webhook
    | yang DITERIMA aplikasi ini (mis. dari paket/aplikasi MOE lain).
    */
    'receiving' => [
        'secret' => env('MOE_WEBHOOKS_RECEIVING_SECRET'),
    ],

];
