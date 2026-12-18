<?php

declare(strict_types=1);

namespace Vanadi\Etims\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Throwable;
use UnitEnum;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Support\CurrentCompany;
use Vanadi\Etims\Services\CodeListSyncService;
use Vanadi\Etims\Services\DeviceInitService;
use Vanadi\Etims\Services\ItemSyncService;
use Vanadi\Etims\Support\CompanyCredentialsStatus;
use Vanadi\Filament\Support\NavigationGate;

/**
 * @property-read Schema $form
 */
class EtimsSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'eTIMS';

    protected static ?int $navigationSort = 0;

    protected static ?string $navigationLabel = 'Company settings';

    protected static ?string $title = 'eTIMS company settings';

    protected static ?string $slug = 'etims-settings';

    protected string $view = 'vanadi-etims::etims-settings';

    /** @var array<string, mixed> */
    public array $data = [];

    /** @var list<string> */
    public array $setupBlockers = [];

    public static function shouldRegisterNavigation(): bool
    {
        if (class_exists(NavigationGate::class)
            && ! NavigationGate::allows('etims')) {
            return false;
        }

        return parent::shouldRegisterNavigation();
    }

    public static function canAccess(): bool
    {
        if (class_exists(NavigationGate::class)
            && ! NavigationGate::allows('etims')) {
            return false;
        }

        return parent::canAccess() && CurrentCompany::get() !== null;
    }

    public function mount(): void
    {
        $company = CurrentCompany::require();
        $this->refreshSetupBlockers($company);
        $this->form->fill([
            'name' => $company->name,
            'kra_pin' => $company->kra_pin,
            'etims_branch_id' => $company->etims_branch_id ?: '00',
            'etims_device_serial' => $company->etims_device_serial,
            'etims_sdc_id' => $company->etims_sdc_id,
            'etims_cmc_key' => $company->etims_cmc_key,
            'run_device_init' => false,
            'sync_after_save' => false,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Callout::make('Finish company setup before syncing with KRA')
                    ->warning()
                    ->description(fn (): string => implode(' · ', $this->setupBlockers))
                    ->visible(fn (): bool => $this->setupBlockers !== []),
                Section::make('Taxpayer')
                    ->description('Required before Sync from KRA or fiscalizing invoices.')
                    ->schema([
                        Placeholder::make('company_name')
                            ->label('Company')
                            ->content(fn (): string => (string) ($this->data['name'] ?? CurrentCompany::get()?->name ?? '—')),
                        TextInput::make('kra_pin')
                            ->label('KRA PIN')
                            ->required()
                            ->maxLength(20)
                            ->helperText('Taxpayer Identification Number used as OSCU tin, e.g. P000000000X.'),
                        TextInput::make('etims_branch_id')
                            ->label('Default branch (bhfId)')
                            ->maxLength(8)
                            ->default('00')
                            ->helperText('Usually 00 for headquarters.'),
                    ])
                    ->columns(2),
                Section::make('OSCU device')
                    ->description('Run device init once to receive the CMC key and SDC ID from KRA.')
                    ->schema([
                        TextInput::make('etims_device_serial')
                            ->label('Device serial (dvcSrlNo)')
                            ->maxLength(255),
                        TextInput::make('etims_sdc_id')
                            ->label('SDC ID')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('etims_cmc_key')
                            ->label('CMC key')
                            ->password()
                            ->revealable()
                            ->helperText('Prefer Init device over pasting production keys.'),
                        Toggle::make('run_device_init')
                            ->label('Run OSCU device init after save')
                            ->helperText('Calls selectInitOsdcInfo with the device serial above.'),
                        Toggle::make('sync_after_save')
                            ->label('Sync classifications & code lists after save')
                            ->helperText('Useful right after PIN and CMC are ready.'),
                    ])
                    ->columns(2),
            ])
            ->statePath('data');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('initDevice')
                ->label('Init device now')
                ->icon(Heroicon::OutlinedCpuChip)
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Initialize OSCU device')
                ->modalDescription('Uses the saved KRA PIN, branch, and device serial on this company.')
                ->action(function (): void {
                    $this->save(persistOnly: true);
                    $company = CurrentCompany::require()->fresh();
                    $result = app(DeviceInitService::class)->initialize(
                        $company,
                        $company->etims_device_serial,
                    );
                    $this->refreshFormFromCompany($company->fresh());
                    $this->refreshSetupBlockers($company->fresh());

                    if ($result->successful) {
                        Notification::make()->title('eTIMS device initialised')->success()->send();

                        return;
                    }

                    Notification::make()
                        ->title('Device init failed')
                        ->body($result->error ?? 'Unknown error')
                        ->danger()
                        ->send();
                }),
            Action::make('syncNow')
                ->label('Sync from KRA')
                ->icon(Heroicon::OutlinedArrowPath)
                ->action(function (): void {
                    $company = CurrentCompany::require()->fresh();
                    if (! CompanyCredentialsStatus::isReadyForSync($company)) {
                        Notification::make()
                            ->title('Set the company KRA PIN first')
                            ->body('Save the taxpayer PIN on this page, then sync.')
                            ->warning()
                            ->send();

                        return;
                    }

                    $cls = app(ItemSyncService::class)->syncClassifications($company);
                    $codes = app(CodeListSyncService::class)->sync($company);

                    if (isset($cls['error']) || isset($codes['error'])) {
                        Notification::make()
                            ->title('Sync failed')
                            ->body($cls['error'] ?? $codes['error'] ?? 'Unknown error')
                            ->danger()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title('Synced from KRA')
                        ->body("{$cls['synced']} classifications · {$codes['synced']} code list rows")
                        ->success()
                        ->send();
                }),
        ];
    }

    public function save(bool $persistOnly = false): void
    {
        $data = $this->form->getState();
        $company = CurrentCompany::require();

        $company->forceFill([
            'kra_pin' => $data['kra_pin'] ?? null,
            'etims_branch_id' => $data['etims_branch_id'] ?: '00',
            'etims_device_serial' => $data['etims_device_serial'] ?? null,
            'etims_cmc_key' => $data['etims_cmc_key'] ?? $company->etims_cmc_key,
        ])->save();

        $company = $company->fresh();
        $this->refreshFormFromCompany($company);
        $this->refreshSetupBlockers($company);

        if ($persistOnly) {
            return;
        }

        if (! empty($data['run_device_init'])) {
            try {
                $result = app(DeviceInitService::class)->initialize(
                    $company,
                    $data['etims_device_serial'] ?? null,
                );
                $company = $company->fresh();
                $this->refreshFormFromCompany($company);
                $this->refreshSetupBlockers($company);

                if (! $result->successful) {
                    Notification::make()
                        ->title('Settings saved, but device init failed')
                        ->body($result->error ?? 'Unknown error')
                        ->warning()
                        ->send();

                    return;
                }
            } catch (Throwable $e) {
                Notification::make()
                    ->title('Settings saved, but device init failed')
                    ->body($e->getMessage())
                    ->warning()
                    ->send();

                return;
            }
        }

        if (! empty($data['sync_after_save'])) {
            $cls = app(ItemSyncService::class)->syncClassifications($company->fresh());
            $codes = app(CodeListSyncService::class)->sync($company->fresh());

            if (isset($cls['error']) || isset($codes['error'])) {
                Notification::make()
                    ->title('Settings saved, but sync failed')
                    ->body($cls['error'] ?? $codes['error'] ?? 'Unknown error')
                    ->warning()
                    ->send();

                return;
            }

            Notification::make()
                ->title('Settings saved and synced')
                ->body("{$cls['synced']} classifications · {$codes['synced']} code list rows")
                ->success()
                ->send();

            return;
        }

        Notification::make()
            ->title('eTIMS company settings saved')
            ->success()
            ->send();
    }

    private function refreshFormFromCompany(Company $company): void
    {
        $this->form->fill([
            'name' => $company->name,
            'kra_pin' => $company->kra_pin,
            'etims_branch_id' => $company->etims_branch_id ?: '00',
            'etims_device_serial' => $company->etims_device_serial,
            'etims_sdc_id' => $company->etims_sdc_id,
            'etims_cmc_key' => $company->etims_cmc_key,
            'run_device_init' => false,
            'sync_after_save' => false,
        ]);
    }

    private function refreshSetupBlockers(Company $company): void
    {
        $this->setupBlockers = CompanyCredentialsStatus::blockers($company);
    }
}
