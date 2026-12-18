<?php

declare(strict_types=1);

namespace Vanadi\Etims\Filament\Resources\EtimsSubmissions\Pages;

use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;
use Vanadi\Etims\Filament\Concerns\InteractsWithEtimsCompanySettings;
use Vanadi\Etims\Filament\Pages\EtimsSettings;
use Vanadi\Etims\Filament\Resources\EtimsSubmissions\EtimsSubmissionResource;

class ListEtimsSubmissions extends ListRecords
{
    use InteractsWithEtimsCompanySettings;

    protected static string $resource = EtimsSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->companySettingsAction(),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Callout::make('Company eTIMS settings incomplete')
                    ->warning()
                    ->description('Fiscalization needs a company KRA PIN and CMC key. Configure them under Company settings.')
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
