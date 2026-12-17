<?php

declare(strict_types=1);

namespace Vanadi\Etims\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Vanadi\Account\AccountServiceProvider;
use Vanadi\Account\Charts\GenericChartTemplate;
use Vanadi\Etims\EtimsServiceProvider;
use Vanadi\L10nKe\L10nKeServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->loadMigrationsFrom(__DIR__.'/../../account/database/migrations');
        $this->loadMigrationsFrom(__DIR__.'/../../l10n-ke/database/migrations');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }

    protected function getPackageProviders($app): array
    {
        return [
            AccountServiceProvider::class,
            L10nKeServiceProvider::class,
            EtimsServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        $app['config']->set('vanadi-account.chart_templates', [
            GenericChartTemplate::class,
        ]);
        $app['config']->set('vanadi-etims.driver', 'mock');
        $app['config']->set('vanadi-etims.queue', false);
        $app['config']->set('vanadi-etims.enabled', true);
        $app['config']->set('queue.default', 'sync');
    }
}
