<?php

declare(strict_types=1);

namespace Vanadi\Etims\Filament\Resources\ItemClassifications\Pages;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Vanadi\Account\Support\CurrentCompany;
use Vanadi\Etims\Filament\Concerns\InteractsWithEtimsCompanySettings;
use Vanadi\Etims\Filament\Pages\EtimsSettings;
use Vanadi\Etims\Filament\Resources\ItemClassifications\ItemClassificationResource;
use Vanadi\Etims\Services\CodeListSyncService;
use Vanadi\Etims\Services\ItemSyncService;
use Vanadi\Etims\Support\CompanyCredentialsStatus;

class ListItemClassifications extends ListRecords
{
    use InteractsWithEtimsCompanySettings;

    protected static string $resource = ItemClassificationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->companySettingsAction(),
            Action::make('sync')
                ->label('Sync from KRA')
                ->icon(Heroicon::OutlinedArrowPath)
                ->action(function (): void {
                    $company = CurrentCompany::require();

                    if (! CompanyCredentialsStatus::isReadyForSync($company)) {
                        $this->notifySyncFailure(
                            'Company KRA PIN is required for eTIMS. Open eTIMS → Company settings to set it.',
                        );

                        return;
                    }

                    $classifications = app(ItemSyncService::class)->syncClassifications($company);
                    if (isset($classifications['error'])) {
                        $this->notifySyncFailure($classifications['error']);

                        return;
                    }

                    $codes = app(CodeListSyncService::class)->sync($company);
                    if (isset($codes['error'])) {
                        $this->notifySyncFailure($codes['error']);

                        return;
                    }

                    Notification::make()
                        ->title('Synced from KRA')
                        ->body("{$classifications['synced']} classifications · {$codes['synced']} code list rows")
                        ->success()
                        ->send();
                }),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Callout::make('Company eTIMS settings incomplete')
                    ->warning()
                    ->description('Set the company KRA PIN (and init the OSCU device) before syncing classifications from KRA.')
                    ->actions([
                        Action::make('openSettings')
                            ->label('Open company settings')
                            ->url(EtimsSettings::getUrl())
                            ->color('warning'),
                    ])
                    ->visible(fn (): bool => $this->companyNeedsEtimsSetup()),
                $this->getTabsContentComponent(),
                RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE),
                EmbeddedTable::make(),
                RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER),
            ]);
    }
}
