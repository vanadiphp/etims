<?php

declare(strict_types=1);

use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Partner;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Services\ChartInstaller;
use Vanadi\Account\Services\InvoiceFactory;
use Vanadi\Account\Services\PostMoveService;
use Vanadi\Etims\Enums\SubmissionStatus;
use Vanadi\Etims\Services\CodeListSyncService;
use Vanadi\Etims\Services\DeviceInitService;
use Vanadi\Etims\Services\FiscalizeMove;
use Vanadi\Etims\Services\ItemSyncService;

it('walks init → classifications → saveItem → sale → credit note on mock OSCU', function (): void {
    $company = Company::query()->create(['name' => 'Nairobi Traders', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'ke');
    $company->refresh()->forceFill([
        'kra_pin' => 'P051234567A',
        'etims_branch_id' => '00',
        'etims_device_serial' => 'DEV-SMOKE-1',
    ])->save();

    $init = app(DeviceInitService::class)->initialize($company->fresh());
    expect($init->successful)->toBeTrue()->and($company->fresh()->etims_cmc_key)->not->toBeEmpty();

    $cls = app(ItemSyncService::class)->syncClassifications($company->fresh());
    expect($cls['synced'])->toBeGreaterThan(0);

    $codes = app(CodeListSyncService::class)->sync($company->fresh());
    expect($codes['synced'])->toBeGreaterThan(0);

    $partner = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'Buyer Ltd',
        'is_customer' => true,
    ]);
    $partner->forceFill(['kra_pin' => 'P051111111B'])->save();

    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Consulting',
        'list_price' => '1000',
        'sale_tax_id' => $company->fresh()->default_sale_tax_id,
        'income_account_id' => $company->fresh()->income_account_id,
    ]);
    $product->forceFill(['etims_item_cls_cd' => '5059690800'])->save();

    $item = app(ItemSyncService::class)->syncProduct($product->fresh());
    expect($item['successful'])->toBeTrue()->and($product->fresh()->etims_item_cd)->not->toBeEmpty();

    $invoice = app(PostMoveService::class)->post(
        app(InvoiceFactory::class)->draft($company->fresh(), $partner->fresh(), [
            ['product' => $product->fresh(), 'quantity' => 1, 'price_unit' => '1000'],
        ])
    );
    $sale = app(FiscalizeMove::class)->queue($invoice);
    expect($sale->status)->toBe(SubmissionStatus::Signed);

    $credit = app(PostMoveService::class)->post(
        app(InvoiceFactory::class)->reverse($invoice->fresh())
    );
    $cn = app(FiscalizeMove::class)->queue($credit);
    expect($cn->status)->toBe(SubmissionStatus::Signed)
        ->and($credit->fresh()->etims_state)->toBe('signed');
});
