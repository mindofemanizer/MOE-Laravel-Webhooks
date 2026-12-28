<?php

declare(strict_types=1);

use Moe\Webhooks\WebhookSigner;

beforeEach(function () {
    $this->signer = new WebhookSigner();
});

it('signs and verifies a payload', function () {
    $signature = $this->signer->sign('{"a":1}', 'secret', 1000);

    expect($signature)->toContain('t=1000')->toContain('v1=')
        ->and($this->signer->verify('{"a":1}', $signature, 'secret', 0))->toBeTrue();
});

it('rejects a tampered payload', function () {
    $signature = $this->signer->sign('{"a":1}', 'secret');

    expect($this->signer->verify('{"a":2}', $signature, 'secret'))->toBeFalse();
});

it('rejects a wrong secret', function () {
    $signature = $this->signer->sign('body', 'secret');

    expect($this->signer->verify('body', $signature, 'other'))->toBeFalse();
});

it('rejects an expired timestamp', function () {
    $signature = $this->signer->sign('body', 'secret', time() - 1000);

    expect($this->signer->verify('body', $signature, 'secret', 300))->toBeFalse();
});

it('rejects a malformed signature header', function () {
    expect($this->signer->verify('body', 'garbage', 'secret'))->toBeFalse();
});
