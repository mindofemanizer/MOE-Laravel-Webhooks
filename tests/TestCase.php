<?php

declare(strict_types=1);

namespace Moe\Webhooks\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Router;
use Moe\Webhooks\WebhooksServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    /**
     * @param \Illuminate\Foundation\Application $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            WebhooksServiceProvider::class,
        ];
    }

    /**
     * @param \Illuminate\Foundation\Application $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        // Kirim langsung tanpa worker selama pengujian.
        $app['config']->set('moe-webhooks.queue.sync', true);
        $app['config']->set('moe-webhooks.receiving.secret', 'test-secret');
        $app['config']->set('moe-webhooks.signature.tolerance', 300);
    }

    /**
     * @param Router $router
     */
    protected function defineRoutes($router): void
    {
        $router->post('/incoming', fn () => response()->json(['ok' => true]))
            ->middleware('webhook.verify');
    }
}
