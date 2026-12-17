<?php

declare(strict_types=1);

use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Partner;
use Vanadi\Account\Services\ChartInstaller;
use Vanadi\Etims\Clients\EtimsClient;
use Vanadi\Etims\Services\BranchCustomerService;
use Vanadi\Etims\Support\OscuCredentials;

it('syncs branch customer via OSCU client', function (): void {
    $company = Company::query()->create(['name' => 'Cust Co', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'ke');
    $company->refresh()->forceFill([
        'kra_pin' => 'P051234567A',
        'etims_cmc_key' => 'cmc',
    ])->save();

    $partner = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'Acme Buyer',
        'email' => 'buyer@example.com',
        'is_customer' => true,
        'kra_pin' => 'P059999999Z',
    ]);

    $result = app(BranchCustomerService::class)->sync($partner->fresh());

    expect($result['successful'])->toBeTrue()
        ->and($result['raw']['custTin'])->toBe('P059999999Z');
});

it('returns error when partner has no KRA PIN', function (): void {
    $company = Company::query()->create([
        'name' => 'Cust Co',
        'currency' => 'KES',
        'kra_pin' => 'P051234567A',
    ]);

    $partner = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'Anonymous',
        'is_customer' => true,
    ]);

    $result = app(BranchCustomerService::class)->sync($partner->fresh());

    expect($result['successful'])->toBeFalse()
        ->and($result['error'])->toBe('Partner KRA PIN is required.');
});

it('forwards customer payload to the bound client', function (): void {
    $company = Company::query()->create([
        'name' => 'Mock Co',
        'currency' => 'KES',
        'kra_pin' => 'P051234567A',
        'etims_cmc_key' => 'key',
    ]);

    $client = Mockery::mock(EtimsClient::class);
    $client->shouldReceive('saveBranchCustomer')
        ->once()
        ->with(Mockery::on(fn (array $payload) => $payload['custTin'] === 'P051111111B' && $payload['custNm'] === 'Named'), Mockery::type(OscuCredentials::class))
        ->andReturn(['successful' => true, 'raw' => []]);

    $this->app->instance(EtimsClient::class, $client);

    $partner = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'Named',
        'kra_pin' => 'P051111111B',
        'is_customer' => true,
    ]);

    $result = app(BranchCustomerService::class)->sync($partner->fresh());

    expect($result['successful'])->toBeTrue();
});
