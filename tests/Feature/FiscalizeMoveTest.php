<?php

declare(strict_types=1);

use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Partner;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Services\ChartInstaller;
use Vanadi\Account\Services\InvoiceFactory;
use Vanadi\Account\Services\PostMoveService;
use Vanadi\Etims\Enums\SubmissionStatus;
use Vanadi\Etims\Services\FiscalizeMove;

it('soft-fails never and signs a posted invoice via mock OSCU', function (): void {
    $company = Company::query()->create([
        'name' => 'Nairobi Traders',
        'currency' => 'KES',
    ]);
    app(ChartInstaller::class)->install($company, 'ke');
    $company->refresh()->forceFill(['kra_pin' => 'P051234567A'])->save();

    $partner = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'Buyer Ltd',
        'is_customer' => true,
    ]);
    $partner->forceFill(['kra_pin' => 'P059999999Z'])->save();

    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Service',
        'list_price' => '1000',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
    ]);
    $product->forceFill([
        'etims_item_cd' => 'KE1NTXU0000001',
        'etims_item_cls_cd' => '5059690800',
        'etims_pkg_unit_cd' => 'NT',
        'etims_qty_unit_cd' => 'U',
    ])->save();

    $invoice = app(PostMoveService::class)->post(
        app(InvoiceFactory::class)->draft($company, $partner->fresh(), [
            ['product' => $product->fresh(), 'quantity' => 1, 'price_unit' => '1000'],
        ])
    );

    expect($invoice->state->value)->toBe('posted');

    $submission = app(FiscalizeMove::class)->queue($invoice);

    expect($submission)->not->toBeNull()
        ->and($submission->status)->toBe(SubmissionStatus::Signed)
        ->and($submission->invc_no)->toBe(1);

    $invoice->refresh();

    expect($invoice->etims_state)->toBe('signed')
        ->and($invoice->etims_invc_no)->toBe(1)
        ->and($invoice->etims_cu_invoice_no)->toStartWith('CU')
        ->and($invoice->etims_signature)->not->toBeEmpty()
        ->and($invoice->etims_qr)->toContain('etims.kra.go.ke')
        ->and($invoice->etims_last_error)->toBeNull();
});

it('allocates sequential invc numbers per branch', function (): void {
    $company = Company::query()->create([
        'name' => 'Nairobi Traders',
        'currency' => 'KES',
    ]);
    app(ChartInstaller::class)->install($company, 'ke');
    $company->refresh()->forceFill(['kra_pin' => 'P051234567A'])->save();

    $partner = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'Buyer Ltd',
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

    $fiscalize = app(FiscalizeMove::class);
    $factory = app(InvoiceFactory::class);
    $poster = app(PostMoveService::class);

    $first = $fiscalize->queue($poster->post($factory->draft($company, $partner, [
        ['product' => $product, 'quantity' => 1, 'price_unit' => '100'],
    ])));
    $second = $fiscalize->queue($poster->post($factory->draft($company, $partner, [
        ['product' => $product, 'quantity' => 1, 'price_unit' => '100'],
    ])));

    expect($first->invc_no)->toBe(1)
        ->and($second->invc_no)->toBe(2);
});
