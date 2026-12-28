<?php

declare(strict_types=1);

namespace Moe\Webhooks\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $webhook_endpoint_id
 * @property string $uuid
 * @property string $event
 * @property array<string, mixed> $payload
 * @property string $status
 * @property int $attempts
 * @property int|null $response_status
 * @property string|null $response_body
 * @property string|null $error
 * @property \Illuminate\Support\Carbon|null $delivered_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class WebhookDelivery extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_SUCCESS = 'success';
    public const STATUS_FAILED = 'failed';

    protected $table = 'webhook_deliveries';

    /** @var list<string> */
    protected $fillable = [
        'webhook_endpoint_id',
        'uuid',
        'event',
        'payload',
        'status',
        'attempts',
        'response_status',
        'response_body',
        'error',
        'delivered_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'payload' => 'array',
        'attempts' => 'integer',
        'response_status' => 'integer',
        'delivered_at' => 'datetime',
    ];

    public function getConnectionName(): ?string
    {
        $connection = config('moe-webhooks.connection');

        return is_string($connection) && $connection !== ''
            ? $connection
            : parent::getConnectionName();
    }

    /**
     * @return BelongsTo<WebhookEndpoint, $this>
     */
    public function endpoint(): BelongsTo
    {
        return $this->belongsTo(WebhookEndpoint::class, 'webhook_endpoint_id');
    }

    public function markSucceeded(int $status, ?string $body): void
    {
        $this->forceFill([
            'status' => self::STATUS_SUCCESS,
            'response_status' => $status,
            'response_body' => $body,
            'error' => null,
            'delivered_at' => now(),
        ])->save();
    }

    public function markFailed(?int $status, ?string $body, ?string $error): void
    {
        $this->forceFill([
            'status' => self::STATUS_FAILED,
            'response_status' => $status,
            'response_body' => $body,
            'error' => $error,
        ])->save();
    }
}
