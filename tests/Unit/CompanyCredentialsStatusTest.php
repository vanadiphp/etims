<?php

declare(strict_types=1);

use Vanadi\Account\Models\Company;
use Vanadi\Etims\Support\CompanyCredentialsStatus;
use Vanadi\Etims\Support\MissingEtimsCredentialsException;

it('reports missing pin and cmc blockers', function (): void {
    config(['vanadi-etims.cmc_key' => null]);

    $company = Company::query()->create(['name' => 'Bare', 'currency' => 'KES']);

    expect(CompanyCredentialsStatus::hasKraPin($company))->toBeFalse()
        ->and(CompanyCredentialsStatus::hasDeviceSerial($company))->toBeFalse()
        ->and(CompanyCredentialsStatus::hasCmcKey($company))->toBeFalse()
        ->and(CompanyCredentialsStatus::isReadyForSync($company))->toBeFalse()
        ->and(CompanyCredentialsStatus::blockers($company))->toContain('KRA PIN is missing')
        ->and(CompanyCredentialsStatus::blockers($company))->toContain('CMC key is missing (run device init)');
});

it('treats config cmc fallback as ready', function (): void {
    config(['vanadi-etims.cmc_key' => 'from-config']);

    $company = Company::query()->create([
        'name' => 'Ready',
        'currency' => 'KES',
        'kra_pin' => 'P051234567A',
        'etims_device_serial' => 'SER-1',
    ]);

    expect(CompanyCredentialsStatus::hasKraPin($company))->toBeTrue()
        ->and(CompanyCredentialsStatus::hasDeviceSerial($company))->toBeTrue()
        ->and(CompanyCredentialsStatus::hasCmcKey($company))->toBeTrue()
        ->and(CompanyCredentialsStatus::isReadyForSync($company))->toBeTrue()
        ->and(CompanyCredentialsStatus::blockers($company))->toBe([]);
});

it('builds actionable missing credential messages', function (): void {
    expect(MissingEtimsCredentialsException::kraPin()->getMessage())->toContain('Company settings')
        ->and(MissingEtimsCredentialsException::deviceSerial()->getMessage())->toContain('Device serial');
});
