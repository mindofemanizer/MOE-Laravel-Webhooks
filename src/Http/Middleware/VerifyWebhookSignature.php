<?php

declare(strict_types=1);

namespace Moe\Webhooks\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Moe\Webhooks\WebhookSigner;
use Symfony\Component\HttpFoundation\Response;

class VerifyWebhookSignature
{
    public function __construct(private readonly WebhookSigner $signer)
    {
    }

    /**
     * Verifikasi webhook yang DITERIMA aplikasi ini.
     *
     * Usage: ->middleware('webhook.verify') atau ->middleware('webhook.verify:my-secret')
     */
    public function handle(Request $request, Closure $next, ?string $secret = null): Response
    {
        if ($secret === null || $secret === '') {
            $configured = config('moe-webhooks.receiving.secret');
            $secret = is_string($configured) ? $configured : '';
        }

        $headerName = config('moe-webhooks.signature.header', 'X-Webhook-Signature');
        $headerName = is_string($headerName) ? $headerName : 'X-Webhook-Signature';

        $tolerance = (int) config('moe-webhooks.signature.tolerance', 300);

        $signature = $request->header($headerName);
        $signature = is_string($signature) ? $signature : '';

        if ($secret === '' || ! $this->signer->verify($request->getContent(), $signature, $secret, $tolerance)) {
            abort(Response::HTTP_UNAUTHORIZED, 'Invalid webhook signature.');
        }

        return $next($request);
    }
}
