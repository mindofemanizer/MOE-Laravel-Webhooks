<?php

declare(strict_types=1);

namespace Moe\Webhooks\Console;

use Illuminate\Console\Command;
use Moe\Webhooks\Models\WebhookDelivery;

class PruneWebhookDeliveriesCommand extends Command
{
    protected $signature = 'webhooks:prune {--days= : Umur maksimum (hari); default dari config}';

    protected $description = 'Hapus record delivery webhook yang lebih tua dari N hari.';

    public function handle(): int
    {
        $daysOption = $this->option('days');
        $days = is_numeric($daysOption)
            ? (int) $daysOption
            : (int) config('moe-webhooks.prune_after_days', 30);

        $cutoff = now()->subDays($days);

        $deleted = WebhookDelivery::query()
            ->where('created_at', '<', $cutoff)
            ->delete();

        $this->info("Menghapus {$deleted} record delivery lebih tua dari {$days} hari.");

        return self::SUCCESS;
    }
}
