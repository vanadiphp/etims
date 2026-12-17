<?php

declare(strict_types=1);

namespace Vanadi\Etims\Vanadi;

use Vanadi\Etims\EtimsPlugin;
use Vanadi\Etims\Filament\Resources\EtimsSubmissions\EtimsSubmissionResource;
use Vanadi\Etims\Filament\Resources\ItemClassifications\ItemClassificationResource;
use Vanadi\Filament\Contracts\VanadiModule;

final class EtimsModule implements VanadiModule
{
    public function id(): string
    {
        return 'etims';
    }

    public function label(): string
    {
        return 'Kenya eTIMS';
    }

    public function dependsOn(): array
    {
        return ['account', 'l10n-ke'];
    }

    public function panels(): array
    {
        return [];
    }

    public function pluginsFor(string $panelId): array
    {
        if ($panelId !== 'accounting') {
            return [];
        }

        return [EtimsPlugin::make()];
    }

    public function resources(): array
    {
        return [
            EtimsSubmissionResource::class,
            ItemClassificationResource::class,
        ];
    }
}
