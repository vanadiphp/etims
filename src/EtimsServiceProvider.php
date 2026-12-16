<?php

declare(strict_types=1);

namespace Vanadi\Etims;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Vanadi\Etims\Clients\EtimsClient;
use Vanadi\Etims\Clients\LiveEtimsClient;
use Vanadi\Etims\Clients\MockEtimsClient;

class EtimsServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('vanadi-etims')
            ->hasConfigFile('vanadi-etims')
            ->hasViews()
            ->discoversMigrations();
    }

    public function packageRegistered(): void
    {
        $this->app->bind(EtimsClient::class, function ($app): EtimsClient {
            return match (config('vanadi-etims.driver', 'mock')) {
                'live' => $app->make(LiveEtimsClient::class),
                default => $app->make(MockEtimsClient::class),
            };
        });
    }
}
