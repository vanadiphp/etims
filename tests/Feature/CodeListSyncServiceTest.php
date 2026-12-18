<?php

declare(strict_types=1);

use Vanadi\Account\Models\Company;
use Vanadi\Account\Services\ChartInstaller;
use Vanadi\Etims\Models\EtimsCodeList;
use Vanadi\Etims\Services\CodeListSyncService;

it('returns a soft error when syncing code lists without a KRA PIN', function (): void {
    $company = Company::query()->create(['name' => 'No PIN', 'currency' => 'KES']);

    $result = app(CodeListSyncService::class)->sync($company);

    expect($result['synced'])->toBe(0)
        ->and($result['error'] ?? null)->toContain('KRA PIN');
});

it('syncs code lists from mock OSCU into the database', function (): void {
    $company = Company::query()->create(['name' => 'Codes', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'ke');
    $company->refresh()->forceFill([
        'kra_pin' => 'P051234567A',
        'etims_cmc_key' => 'cmc',
    ])->save();

    $result = app(CodeListSyncService::class)->sync($company->fresh());

    expect($result['synced'])->toBeGreaterThan(5)
        ->and(EtimsCodeList::query()->where('company_id', $company->id)->count())->toBe($result['synced']);
});

it('exposes ordered code options for a class', function (): void {
    $company = Company::query()->create(['name' => 'Opts', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'ke');
    $company->refresh()->forceFill([
        'kra_pin' => 'P051234567A',
        'etims_cmc_key' => 'cmc',
    ])->save();

    app(CodeListSyncService::class)->sync($company->fresh());

    $options = app(CodeListSyncService::class)->options($company, '10');

    expect($options)->toHaveKey('01')
        ->and($options['01'])->toBe('Cash');
});
