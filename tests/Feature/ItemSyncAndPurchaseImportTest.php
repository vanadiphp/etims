<?php

declare(strict_types=1);

use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Move;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Services\ChartInstaller;
use Vanadi\Etims\Models\EtimsItemClassification;
use Vanadi\Etims\Services\ItemSyncService;
use Vanadi\Etims\Services\PurchaseImportService;

it('returns a soft error when syncing classifications without a KRA PIN', function (): void {
    $company = Company::query()->create(['name' => 'No PIN', 'currency' => 'KES']);

    $result = app(ItemSyncService::class)->syncClassifications($company);

    expect($result['synced'])->toBe(0)
        ->and($result['error'] ?? null)->toContain('KRA PIN');
});

it('returns a soft error when syncing a product without a KRA PIN', function (): void {
    $company = Company::query()->create(['name' => 'No PIN', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'ke');
    $company->refresh();

    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Widget',
        'list_price' => '100',
        'sale_tax_id' => $company->default_sale_tax_id,
    ]);

    $result = app(ItemSyncService::class)->syncProduct($product->fresh());

    expect($result['successful'])->toBeFalse()
        ->and($result['error'] ?? null)->toContain('KRA PIN');
});

it('caches item classifications from OSCU', function (): void {
    $company = Company::query()->create(['name' => 'Nairobi', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'ke');
    $company->refresh()->forceFill([
        'kra_pin' => 'P051234567A',
        'etims_cmc_key' => 'mock-cmc',
        'etims_branch_id' => '00',
    ])->save();

    $result = app(ItemSyncService::class)->syncClassifications($company->fresh());

    expect($result['synced'])->toBe(2)
        ->and(EtimsItemClassification::query()->where('company_id', $company->id)->count())->toBe(2);
});

it('syncs a product via saveItem and stamps etims_synced_at', function (): void {
    $company = Company::query()->create(['name' => 'Nairobi', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'ke');
    $company->refresh()->forceFill([
        'kra_pin' => 'P051234567A',
        'etims_cmc_key' => 'mock-cmc',
    ])->save();

    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Widget',
        'list_price' => '100',
        'sale_tax_id' => $company->default_sale_tax_id,
        'etims_item_cls_cd' => '5059690800',
    ]);

    $result = app(ItemSyncService::class)->syncProduct($product->fresh());

    expect($result['successful'])->toBeTrue();
    $product->refresh();
    expect($product->etims_item_cd)->not->toBeEmpty()
        ->and($product->etims_synced_at)->not->toBeNull();
});

it('imports purchase sales as draft vendor bills', function (): void {
    $company = Company::query()->create(['name' => 'Nairobi', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'ke');
    $company->refresh()->forceFill([
        'kra_pin' => 'P051234567A',
        'etims_cmc_key' => 'mock-cmc',
    ])->save();

    $result = app(PurchaseImportService::class)->importDraftBills($company->fresh());

    expect($result['imported'])->toBe(1)
        ->and($result['drafts'])->toHaveCount(1);

    $move = Move::query()->findOrFail($result['drafts'][0]);
    expect($move->move_type)->toBe(MoveType::InInvoice)
        ->and($move->state->value)->toBe('draft')
        ->and($move->ref)->toContain('eTIMS');

    $again = app(PurchaseImportService::class)->importDraftBills($company->fresh());
    expect($again['imported'])->toBe(0)
        ->and($again['skipped'])->toBe(1);
});
