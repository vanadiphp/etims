<?php

declare(strict_types=1);

namespace Vanadi\Etims\Vanadi;

use Vanadi\Account\Vanadi\AccountModule;
use Vanadi\Etims\EtimsPlugin;
use Vanadi\Etims\Filament\Resources\EtimsSubmissions\EtimsSubmissionResource;
use Vanadi\Etims\Filament\Resources\ItemClassifications\ItemClassificationResource;

/** @see AccountModule */
final class EtimsModule
{
    public function id(): string
    {
        return 'etims';
    }

    public function label(): string
    {
        return 'Kenya eTIMS';
    }

    public function description(): string
    {
        return 'KRA eTIMS fiscalization, item classifications, and submission outbox.';
    }

    public function icon(): string
    {
        return 'heroicon-o-qr-code';
    }

    public function color(): string
    {
        return '#F1511B';
    }

    /**
     * Optional logo URL for the Apps card (overrides icon when set).
     */
    public function logo(): ?string
    {
        return null;
    }

    /**
     * @return list<string>
     */
    public function dependsOn(): array
    {
        return ['account', 'l10n-ke'];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function panels(): array
    {
        return [];
    }

    /**
     * @return list<object>
     */
    public function pluginsFor(string $panelId): array
    {
        if ($panelId !== 'accounting') {
            return [];
        }

        return [EtimsPlugin::make()];
    }

    /**
     * @return list<class-string>
     */
    public function resources(): array
    {
        return [
            EtimsSubmissionResource::class,
            ItemClassificationResource::class,
        ];
    }
}
