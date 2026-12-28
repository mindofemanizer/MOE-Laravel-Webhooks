<?php

declare(strict_types=1);

namespace Moe\Webhooks;

use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Moe\Webhooks\Events\WebhookFailed;
use Moe\Webhooks\Events\WebhookSucceeded;
use Moe\Webhooks\Jobs\SendWebhookJob;
use Moe\Webhooks\Models\WebhookDelivery;
use Moe\Webhooks\Models\WebhookEndpoint;
use Throwable;

class WebhookManager
{
    public function __construct(private readonly WebhookSigner $signer)
    {
    }

    /**
     * Buat delivery untuk setiap endpoint aktif yang men-subscribe event, lalu
     * antrekan pengirimannya. Mengembalikan daftar delivery yang dibuat.
     *
     * @param array<string, mixed> $payload
     * @return EloquentCollection<int, WebhookDelivery>
     */
    public function dispatch(string $event, array $payload): EloquentCollection
    {
        $endpoints = WebhookEndpoint::query()->active()->get()->filter(
            fn (WebhookEndpoint $endpoint): bool => $endpoint->subscribesTo($event)
        );

        /** @var EloquentCollection<int, WebhookDelivery> $deliveries */
        $deliveries = new EloquentCollection();

        foreach ($endpoints as $endpoint) {
            $delivery = new WebhookDelivery([
                'webhook_endpoint_id' => $endpoint->getKey(),
                'uuid' => (string) Str::uuid(),
                'event' => $event,
                'payload' => $payload,
                'status' => WebhookDelivery::STATUS_PENDING,
                'attempts' => 0,
            ]);
            $delivery->save();

            $deliveries->push($delivery);
            $this->queue($delivery);
        }

        return $deliveries;
    }

    /**
     * Kirim satu delivery sekarang (sinkron). Mengembalikan true bila sukses.
     */
    public function send(WebhookDelivery $delivery): bool
    {
        $endpoint = $delivery->endpoint;

        if (! $endpoint instanceof WebhookEndpoint) {
            return false;
        }

        $delivery->forceFill(['attempts' => $delivery->attempts + 1])->save();

        $body = $this->buildBody($delivery);
        $signature = $this->signer->sign($body, $endpoint->secret);

        $headers = [
            $this->configString('moe-webhooks.signature.header', 'X-Webhook-Signature') => $signature,
            $this->configString('moe-webhooks.signature.event_header', 'X-Webhook-Event') => $delivery->event,
            $this->configString('moe-webhooks.signature.id_header', 'X-Webhook-Id') => $delivery->uuid,
        ];

        try {
            $response = Http::withHeaders($headers)
                ->timeout((int) config('moe-webhooks.http.timeout', 10))
                ->connectTimeout((int) config('moe-webhooks.http.connect_timeout', 5))
                ->withOptions(['verify' => (bool) config('moe-webhooks.http.verify_ssl', true)])
                ->withBody($body, 'application/json')
                ->post($endpoint->url);
        } catch (Throwable $e) {
            return $this->fail($delivery, $endpoint, null, null, $e->getMessage());
        }

        if ($response->successful()) {
            $delivery->markSucceeded($response->status(), $this->truncate($response->body()));
            $this->resetFailures($endpoint);
            event(new WebhookSucceeded($delivery));

            return true;
        }

        return $this->fail(
            $delivery,
            $endpoint,
            $response->status(),
            $this->truncate($response->body()),
            'HTTP ' . $response->status()
        );
    }

    protected function queue(WebhookDelivery $delivery): void
    {
        if ((bool) config('moe-webhooks.queue.sync', false)) {
            $this->send($delivery);

            return;
        }

        app(Dispatcher::class)->dispatch(new SendWebhookJob((int) $delivery->getKey()));
    }

    protected function fail(
        WebhookDelivery $delivery,
        WebhookEndpoint $endpoint,
        ?int $status,
        ?string $body,
        string $error
    ): bool {
        $delivery->markFailed($status, $body, $error);

        $endpoint->forceFill(['consecutive_failures' => $endpoint->consecutive_failures + 1])->save();

        $threshold = config('moe-webhooks.auto_disable_after');
        if (is_int($threshold) && $threshold > 0 && $endpoint->consecutive_failures >= $threshold) {
            $endpoint->forceFill(['active' => false, 'disabled_at' => now()])->save();
        }

        event(new WebhookFailed($delivery));

        return false;
    }

    protected function resetFailures(WebhookEndpoint $endpoint): void
    {
        if ($endpoint->consecutive_failures !== 0) {
            $endpoint->forceFill(['consecutive_failures' => 0])->save();
        }
    }

    protected function buildBody(WebhookDelivery $delivery): string
    {
        return (string) json_encode([
            'id' => $delivery->uuid,
            'event' => $delivery->event,
            'timestamp' => now()->toIso8601String(),
            'data' => $delivery->payload,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    protected function truncate(string $body): string
    {
        $max = (int) config('moe-webhooks.max_response_bytes', 65536);

        return strlen($body) > $max ? substr($body, 0, $max) : $body;
    }

    protected function configString(string $key, string $default): string
    {
        $value = config($key, $default);

        return is_string($value) && $value !== '' ? $value : $default;
    }
}
