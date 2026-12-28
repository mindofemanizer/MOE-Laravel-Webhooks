<?php

declare(strict_types=1);

namespace Moe\Webhooks\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Moe\Webhooks\Models\WebhookDelivery;
use Moe\Webhooks\WebhookManager;

class SendWebhookJob implements ShouldQueue
{
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries;

    public function __construct(public int $deliveryId)
    {
        $this->tries = max(1, (int) config('moe-webhooks.retries.tries', 3));

        $connection = config('moe-webhooks.queue.connection');
        if (is_string($connection) && $connection !== '') {
            $this->connection = $connection;
        }

        $queue = config('moe-webhooks.queue.queue');
        if (is_string($queue) && $queue !== '') {
            $this->queue = $queue;
        }
    }

    public function handle(WebhookManager $manager): void
    {
        $delivery = WebhookDelivery::query()->find($this->deliveryId);

        if (! $delivery instanceof WebhookDelivery) {
            return;
        }

        $ok = $manager->send($delivery);

        if (! $ok && $this->attempts() < $this->tries) {
            $this->release($this->backoffForAttempt($this->attempts()));
        }
    }

    protected function backoffForAttempt(int $attempt): int
    {
        $backoff = config('moe-webhooks.retries.backoff', [10, 60, 300]);

        if (! is_array($backoff) || $backoff === []) {
            return 60;
        }

        $values = array_values(array_map('intval', $backoff));
        $index = max(0, $attempt - 1);

        return $values[$index] ?? $values[count($values) - 1];
    }
}
