<?php

declare(strict_types=1);

namespace Vanadi\Etims;

use Filament\Contracts\Plugin;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\Support\Icons\Heroicon;
use Vanadi\Etims\Filament\Pages\EtimsSettings;
use Vanadi\Etims\Filament\Resources\EtimsSubmissions\EtimsSubmissionResource;
use Vanadi\Etims\Filament\Resources\ItemClassifications\ItemClassificationResource;

class EtimsPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'vanadi-etims';
    }

    public function register(Panel $panel): void
    {
        $panel
            ->navigationGroups([
                NavigationGroup::make('eTIMS')->icon(Heroicon::OutlinedDocumentCheck),
            ])
            ->pages([
                EtimsSettings::class,
            ])
            ->resources([
                EtimsSubmissionResource::class,
                ItemClassificationResource::class,
            ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
