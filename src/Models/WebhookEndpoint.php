<?php

declare(strict_types=1);

namespace Moe\Webhooks\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string|null $name
 * @property string $url
 * @property string $secret
 * @property array<int, string>|null $events
 * @property bool $active
 * @property string|null $description
 * @property int $consecutive_failures
 * @property \Illuminate\Support\Carbon|null $disabled_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class WebhookEndpoint extends Model
{
    protected $table = 'webhook_endpoints';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'url',
        'secret',
        'events',
        'active',
        'description',
        'consecutive_failures',
        'disabled_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'events' => 'array',
        'active' => 'boolean',
        'consecutive_failures' => 'integer',
        'disabled_at' => 'datetime',
    ];

    /** @var list<string> */
    protected $hidden = [
        'secret',
    ];

    public function getConnectionName(): ?string
    {
        $connection = config('moe-webhooks.connection');

        return is_string($connection) && $connection !== ''
            ? $connection
            : parent::getConnectionName();
    }

    /**
     * @return HasMany<WebhookDelivery, $this>
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(WebhookDelivery::class, 'webhook_endpoint_id');
    }

    /**
     * Apakah endpoint ini men-subscribe event tertentu.
     * events null/[] berarti berlangganan SEMUA event.
     */
    public function subscribesTo(string $event): bool
    {
        $events = $this->events;

        if ($events === null || $events === []) {
            return true;
        }

        return in_array($event, $events, true);
    }

    /**
     * @param Builder<WebhookEndpoint> $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }
}
