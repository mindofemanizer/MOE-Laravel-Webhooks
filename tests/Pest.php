<?php

use Moe\Webhooks\Models\WebhookEndpoint;
use Moe\Webhooks\Tests\TestCase;

uses(TestCase::class)->in(__DIR__);

/**
 * @param array<string, mixed> $attributes
 */
function makeEndpoint(array $attributes = []): WebhookEndpoint
{
    return WebhookEndpoint::create(array_merge([
        'url' => 'https://example.test/hook',
        'secret' => 'shh',
        'active' => true,
        'events' => null,
    ], $attributes));
}
