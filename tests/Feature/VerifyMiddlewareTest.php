<?php

declare(strict_types=1);

use Moe\Webhooks\WebhookSigner;

it('passes a correctly signed incoming webhook', function () {
    $body = (string) json_encode(['hello' => 'world']);
    $signature = app(WebhookSigner::class)->sign($body, 'test-secret');

    $this->call('POST', '/incoming', [], [], [], [
        'HTTP_X_WEBHOOK_SIGNATURE' => $signature,
        'CONTENT_TYPE' => 'application/json',
    ], $body)->assertOk();
});

it('rejects an unsigned incoming webhook', function () {
    $this->postJson('/incoming', ['hello' => 'world'])->assertStatus(401);
});

it('rejects a wrongly signed incoming webhook', function () {
    $body = (string) json_encode(['hello' => 'world']);
    $signature = app(WebhookSigner::class)->sign($body, 'WRONG-secret');

    $this->call('POST', '/incoming', [], [], [], [
        'HTTP_X_WEBHOOK_SIGNATURE' => $signature,
        'CONTENT_TYPE' => 'application/json',
    ], $body)->assertStatus(401);
});
