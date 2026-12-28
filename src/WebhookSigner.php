<?php

declare(strict_types=1);

namespace Moe\Webhooks;

class WebhookSigner
{
    /**
     * Hasilkan header tanda tangan: "t=<timestamp>,v1=<hmac-sha256>".
     */
    public function sign(string $payload, string $secret, ?int $timestamp = null): string
    {
        $timestamp ??= time();
        $signature = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);

        return "t={$timestamp},v1={$signature}";
    }

    /**
     * Verifikasi tanda tangan terhadap payload mentah, dengan toleransi timestamp
     * (detik) untuk mencegah replay. Toleransi 0 menonaktifkan cek waktu.
     */
    public function verify(string $payload, string $header, string $secret, int $tolerance = 300): bool
    {
        $parts = $this->parse($header);

        if (! isset($parts['t'], $parts['v1'])) {
            return false;
        }

        $timestamp = (int) $parts['t'];

        if ($tolerance > 0 && abs(time() - $timestamp) > $tolerance) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);

        return hash_equals($expected, $parts['v1']);
    }

    /**
     * @return array<string, string>
     */
    private function parse(string $header): array
    {
        $result = [];

        foreach (explode(',', $header) as $pair) {
            $kv = explode('=', trim($pair), 2);

            if (count($kv) === 2) {
                $result[$kv[0]] = $kv[1];
            }
        }

        return $result;
    }
}
