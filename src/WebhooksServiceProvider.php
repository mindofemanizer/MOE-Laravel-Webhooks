<?php

declare(strict_types=1);

namespace Moe\Webhooks;

use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Moe\Webhooks\Console\PruneWebhookDeliveriesCommand;
use Moe\Webhooks\Console\RetryWebhookCommand;
use Moe\Webhooks\Http\Middleware\VerifyWebhookSignature;

class WebhooksServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/moe-webhooks.php',
            'moe-webhooks'
        );

        $this->app->singleton(WebhookSigner::class);
        $this->app->singleton(WebhookManager::class);
        $this->app->alias(WebhookManager::class, 'moe.webhooks');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        $this->publishes([
            __DIR__ . '/../config/moe-webhooks.php' => config_path('moe-webhooks.php'),
        ], 'moe-webhooks-config');

        $this->publishes([
            __DIR__ . '/../database/migrations' => database_path('migrations'),
        ], 'moe-webhooks-migrations');

        /** @var Router $router */
        $router = $this->app['router'];
        $router->aliasMiddleware('webhook.verify', VerifyWebhookSignature::class);

        if ($this->app->runningInConsole()) {
            $this->commands([
                RetryWebhookCommand::class,
                PruneWebhookDeliveriesCommand::class,
            ]);
        }
    }
}
