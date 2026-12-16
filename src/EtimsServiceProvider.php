<?php

declare(strict_types=1);

namespace Vanadi\Etims;

use Illuminate\Support\Facades\Event;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Vanadi\Account\Events\MovePosted;
use Vanadi\Etims\Clients\EtimsClient;
use Vanadi\Etims\Clients\LiveEtimsClient;
use Vanadi\Etims\Clients\MockEtimsClient;
use Vanadi\Etims\Commands\ImportPurchasesCommand;
use Vanadi\Etims\Commands\RetryFailedSubmissionsCommand;
use Vanadi\Etims\Commands\SyncCodeListsCommand;
use Vanadi\Etims\Commands\SyncItemClassificationsCommand;
use Vanadi\Etims\Listeners\FiscalizePostedMove;

class EtimsServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('vanadi-etims')
            ->hasConfigFile('vanadi-etims')
            ->hasViews()
            ->hasCommands([
                RetryFailedSubmissionsCommand::class,
                SyncItemClassificationsCommand::class,
                SyncCodeListsCommand::class,
                ImportPurchasesCommand::class,
            ])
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

    public function packageBooted(): void
    {
        Event::listen(MovePosted::class, FiscalizePostedMove::class);
    }
}
