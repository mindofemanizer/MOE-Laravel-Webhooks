<?php

declare(strict_types=1);

namespace Moe\Webhooks\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Illuminate\Database\Eloquent\Collection<int, \Moe\Webhooks\Models\WebhookDelivery> dispatch(string $event, array<string, mixed> $payload)
 * @method static bool send(\Moe\Webhooks\Models\WebhookDelivery $delivery)
 *
 * @see \Moe\Webhooks\WebhookManager
 */
class Webhook extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'moe.webhooks';
    }
}
