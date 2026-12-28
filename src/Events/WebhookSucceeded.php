<?php

declare(strict_types=1);

namespace Moe\Webhooks\Events;

use Moe\Webhooks\Models\WebhookDelivery;

class WebhookSucceeded
{
    public function __construct(
        public readonly WebhookDelivery $delivery,
    ) {
    }
}
