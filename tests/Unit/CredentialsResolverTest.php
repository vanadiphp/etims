<?php

declare(strict_types=1);

use Vanadi\Account\Models\Company;
use Vanadi\Etims\Support\CredentialsResolver;
use Vanadi\Etims\Support\MissingEtimsCredentialsException;
use Vanadi\Etims\Support\OscuCredentials;

it('resolves OSCU credentials from company fields and config fallback', function (): void {
    config(['vanadi-etims.cmc_key' => 'config-cmc']);

    $company = Company::query()->create([
        'name' => 'Cred Co',
        'currency' => 'KES',
        'kra_pin' => 'P051234567A',
        'etims_branch_id' => '02',
        'etims_sdc_id' => 'SDC1',
        'etims_device_serial' => 'SER123',
    ]);

    $creds = app(CredentialsResolver::class)->forCompany($company);

    expect($creds)->toBeInstanceOf(OscuCredentials::class)
        ->and($creds->tin)->toBe('P051234567A')
        ->and($creds->bhfId)->toBe('02')
        ->and($creds->cmcKey)->toBe('config-cmc')
        ->and($creds->sdcId)->toBe('SDC1')
        ->and($creds->deviceSerial)->toBe('SER123');
});

it('defaults branch id to 00 when unset', function (): void {
    $company = Company::query()->create([
        'name' => 'HQ',
        'currency' => 'KES',
        'kra_pin' => 'P059999999Z',
        'etims_cmc_key' => 'stored-cmc',
    ]);

    $creds = app(CredentialsResolver::class)->forCompany($company);

    expect($creds->bhfId)->toBe('00')
        ->and($creds->cmcKey)->toBe('stored-cmc');
});

it('requires company KRA PIN', function (): void {
    $company = Company::query()->create(['name' => 'No PIN', 'currency' => 'KES']);

    app(CredentialsResolver::class)->forCompany($company);
})->throws(MissingEtimsCredentialsException::class, 'Company KRA PIN is required for eTIMS');
