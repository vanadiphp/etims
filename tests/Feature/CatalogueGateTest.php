<?php

declare(strict_types=1);

use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Partner;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Services\ChartInstaller;
use Vanadi\Account\Services\InvoiceFactory;
use Vanadi\Etims\Services\CatalogueGate;

it('passes when product lines have etims catalogue fields', function (): void {
    $company = Company::query()->create(['name' => 'Gate OK', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'ke');
    $company->refresh();

    $partner = Partner::query()->create(['company_id' => $company->id, 'name' => 'B', 'is_customer' => true]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'OK Item',
        'list_price' => '10',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
        'etims_item_cd' => 'KE1X',
        'etims_item_cls_cd' => '5059690800',
    ]);

    $move = app(InvoiceFactory::class)->draft($company, $partner, [['product' => $product]]);

    app(CatalogueGate::class)->assertReady($move);

    expect(true)->toBeTrue();
});

it('fails when etims_item_cd or etims_item_cls_cd is missing', function (): void {
    config(['vanadi-etims.require_synced_items' => true]);

    $company = Company::query()->create(['name' => 'Gate Bad', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'ke');
    $company->refresh();

    $partner = Partner::query()->create(['company_id' => $company->id, 'name' => 'B', 'is_customer' => true]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Broken',
        'list_price' => '10',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
    ]);

    $move = app(InvoiceFactory::class)->draft($company, $partner, [['product' => $product]]);

    app(CatalogueGate::class)->assertReady($move);
})->throws(RuntimeException::class, 'eTIMS catalogue gate:');

it('skips the gate when require_synced_items is false', function (): void {
    config(['vanadi-etims.require_synced_items' => false]);

    $company = Company::query()->create(['name' => 'Gate Off', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'ke');
    $company->refresh();

    $partner = Partner::query()->create(['company_id' => $company->id, 'name' => 'B', 'is_customer' => true]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'No codes',
        'list_price' => '10',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
    ]);

    $move = app(InvoiceFactory::class)->draft($company, $partner, [['product' => $product]]);

    app(CatalogueGate::class)->assertReady($move);

    expect(true)->toBeTrue();
});

it('normalizes item amounts to two decimals with taxbl plus tax equals tot', function (): void {
    $normalized = app(CatalogueGate::class)->normalizeItemAmounts([
        ['taxblAmt' => '10.005', 'taxAmt' => '1.604', 'prc' => '12.3456'],
    ]);

    expect($normalized[0]['taxblAmt'])->toBe('10.01')
        ->and($normalized[0]['taxAmt'])->toBe('1.60')
        ->and($normalized[0]['totAmt'])->toBe('11.61')
        ->and($normalized[0]['prc'])->toBe('12.35');
});
