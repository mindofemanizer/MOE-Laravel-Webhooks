<?php

declare(strict_types=1);

namespace Moe\Webhooks\Console;

use Illuminate\Console\Command;
use Moe\Webhooks\Models\WebhookDelivery;
use Moe\Webhooks\WebhookManager;

class RetryWebhookCommand extends Command
{
    protected $signature = 'webhooks:retry
                            {delivery? : ID atau UUID delivery yang akan dikirim ulang}
                            {--failed : Kirim ulang semua delivery berstatus failed}';

    protected $description = 'Kirim ulang delivery webhook (satu, atau semua yang gagal).';

    public function handle(WebhookManager $manager): int
    {
        if ($this->option('failed')) {
            $deliveries = WebhookDelivery::query()
                ->where('status', WebhookDelivery::STATUS_FAILED)
                ->get();
        } else {
            $id = $this->argument('delivery');

            if (! is_string($id) || $id === '') {
                $this->error('Sebutkan ID/UUID delivery, atau gunakan --failed.');

                return self::FAILURE;
            }

            $deliveries = WebhookDelivery::query()
                ->where('id', $id)
                ->orWhere('uuid', $id)
                ->get();
        }

        $success = 0;
        foreach ($deliveries as $delivery) {
            if ($manager->send($delivery)) {
                $success++;
            }
        }

        $this->info("Kirim ulang {$deliveries->count()} delivery; sukses {$success}.");

        return self::SUCCESS;
    }
}
