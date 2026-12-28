<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Moe\Webhooks\Events\WebhookFailed;
use Moe\Webhooks\Facades\Webhook;
use Moe\Webhooks\Models\WebhookDelivery;

it('dispatches to subscribed active endpoints and signs the request', function () {
    Http::fake(['*' => Http::response('ok', 200)]);
    makeEndpoint(['events' => ['order.created']]);

    $deliveries = Webhook::dispatch('order.created', ['id' => 1]);

    expect($deliveries)->toHaveCount(1);
    $delivery = $deliveries->first();
    expect($delivery->status)->toBe(WebhookDelivery::STATUS_SUCCESS)
        ->and($delivery->attempts)->toBe(1)
        ->and($delivery->response_status)->toBe(200);

    Http::assertSent(function ($request) {
        $signature = implode('', (array) $request->header('X-Webhook-Signature'));

        return $request->hasHeader('X-Webhook-Event', 'order.created')
            && str_contains($signature, 'v1=');
    });
});

it('skips endpoints not subscribed to the event', function () {
    Http::fake(['*' => Http::response('', 200)]);
    makeEndpoint(['events' => ['invoice.paid']]);

    $deliveries = Webhook::dispatch('order.created', []);

    expect($deliveries)->toHaveCount(0);
    Http::assertNothingSent();
});

it('treats an endpoint with no event list as subscribing to all', function () {
    Http::fake(['*' => Http::response('', 202)]);
    makeEndpoint(['events' => null]);

    $deliveries = Webhook::dispatch('anything.happened', []);

    expect($deliveries)->toHaveCount(1)
        ->and($deliveries->first()->status)->toBe(WebhookDelivery::STATUS_SUCCESS);
});

it('ignores inactive endpoints', function () {
    Http::fake();
    makeEndpoint(['active' => false]);

    expect(Webhook::dispatch('order.created', []))->toHaveCount(0);
});

it('records a failed delivery and fires the failure event', function () {
    Event::fake([WebhookFailed::class]);
    Http::fake(['*' => Http::response('nope', 500)]);
    $endpoint = makeEndpoint();

    $delivery = Webhook::dispatch('order.created', [])->first();

    expect($delivery->status)->toBe(WebhookDelivery::STATUS_FAILED)
        ->and($delivery->response_status)->toBe(500)
        ->and($endpoint->fresh()->consecutive_failures)->toBe(1);

    Event::assertDispatched(WebhookFailed::class);
});

it('disables an endpoint after reaching the failure threshold', function () {
    config()->set('moe-webhooks.auto_disable_after', 2);
    Http::fake(['*' => Http::response('', 500)]);
    $endpoint = makeEndpoint();

    Webhook::dispatch('e', []);
    Webhook::dispatch('e', []);

    $endpoint->refresh();
    expect($endpoint->consecutive_failures)->toBe(2)
        ->and($endpoint->active)->toBeFalse()
        ->and($endpoint->disabled_at)->not->toBeNull();
});

it('resets consecutive failures after a success', function () {
    $endpoint = makeEndpoint(['consecutive_failures' => 3]);
    Http::fake(['*' => Http::response('', 200)]);

    Webhook::dispatch('e', []);

    expect($endpoint->fresh()->consecutive_failures)->toBe(0);
});
