<?php

declare(strict_types=1);

namespace Vanadi\Etims\Filament\Resources\ItemClassifications\Pages;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Vanadi\Account\Support\CurrentCompany;
use Vanadi\Etims\Filament\Resources\ItemClassifications\ItemClassificationResource;
use Vanadi\Etims\Services\ItemSyncService;

class ListItemClassifications extends ListRecords
{
    protected static string $resource = ItemClassificationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sync')
                ->label('Sync from KRA')
                ->icon('heroicon-o-arrow-path')
                ->action(function (): void {
                    $company = CurrentCompany::require();
                    $result = app(ItemSyncService::class)->syncClassifications($company);
                    if (isset($result['error'])) {
                        Notification::make()->title('Sync failed')->body($result['error'])->danger()->send();

                        return;
                    }
                    Notification::make()->title("Synced {$result['synced']} codes")->success()->send();
                }),
        ];
    }
}
