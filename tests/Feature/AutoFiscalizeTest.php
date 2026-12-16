<?php

declare(strict_types=1);

use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Partner;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Services\ChartInstaller;
use Vanadi\Account\Services\InvoiceFactory;
use Vanadi\Account\Services\PostMoveService;
use Vanadi\Etims\Models\EtimsSubmission;

it('auto-fiscalizes posted customer invoices when enabled', function (): void {
    config(['vanadi-etims.auto_fiscalize' => true, 'vanadi-etims.queue' => false]);

    $company = Company::query()->create(['name' => 'Nairobi', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'ke');
    $company->refresh()->forceFill(['kra_pin' => 'P051234567A'])->save();

    $partner = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'Buyer',
        'is_customer' => true,
    ]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Service',
        'list_price' => '100',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
    ]);
    $product->forceFill([
        'etims_item_cd' => 'KE1NTXU0000001',
        'etims_item_cls_cd' => '5059690800',
    ])->save();

    $posted = app(PostMoveService::class)->post(
        app(InvoiceFactory::class)->draft($company, $partner, [
            ['product' => $product, 'quantity' => 1, 'price_unit' => '100'],
        ])
    );

    expect(EtimsSubmission::query()->where('move_id', $posted->id)->exists())->toBeTrue();
    $posted->refresh();
    expect($posted->etims_state)->toBe('signed');
});
