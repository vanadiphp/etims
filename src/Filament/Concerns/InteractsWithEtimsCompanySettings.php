<?php

declare(strict_types=1);

namespace Vanadi\Etims\Filament\Concerns;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Support\CurrentCompany;
use Vanadi\Etims\Filament\Pages\EtimsSettings;
use Vanadi\Etims\Support\CompanyCredentialsStatus;

trait InteractsWithEtimsCompanySettings
{
    protected function companySettingsAction(): Action
    {
        return Action::make('etimsCompanySettings')
            ->label('Company settings')
            ->icon('heroicon-o-cog-6-tooth')
            ->color('gray')
            ->url(fn (): string => EtimsSettings::getUrl())
            ->visible(fn (): bool => CurrentCompany::get() !== null);
    }

    protected function notifySyncFailure(string $error): void
    {
        $notification = Notification::make()
            ->title('Sync failed')
            ->body($error)
            ->danger();

        if ($this->errorLooksLikeMissingCredentials($error) && CurrentCompany::get() !== null) {
            $notification->actions([
                Action::make('openSettings')
                    ->label('Open company settings')
                    ->button()
                    ->url(EtimsSettings::getUrl()),
            ]);
        }

        $notification->send();
    }

    protected function errorLooksLikeMissingCredentials(string $error): bool
    {
        return str_contains($error, 'KRA PIN')
            || str_contains($error, 'CMC key')
            || str_contains($error, 'Device serial')
            || str_contains($error, 'Company settings');
    }

    protected function currentCompanyOrNull(): ?Company
    {
        return CurrentCompany::get();
    }

    protected function companyNeedsEtimsSetup(?Company $company = null): bool
    {
        $company ??= $this->currentCompanyOrNull();

        return $company !== null && CompanyCredentialsStatus::blockers($company) !== [];
    }
}
