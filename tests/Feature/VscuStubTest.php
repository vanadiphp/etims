<?php

declare(strict_types=1);

use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Partner;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Services\ChartInstaller;
use Vanadi\Account\Services\InvoiceFactory;
use Vanadi\Account\Services\PostMoveService;
use Vanadi\Etims\Clients\EtimsClient;
use Vanadi\Etims\Clients\VscuEtimsClient;
use Vanadi\Etims\Enums\SubmissionStatus;
use Vanadi\Etims\Services\DeviceInitService;
use Vanadi\Etims\Services\FiscalizeMove;
use Vanadi\Etims\Support\FiscalPayload;
use Vanadi\Etims\Support\OscuCredentials;

it('resolves the VSCU client when the driver is vscu', function (): void {
    config(['vanadi-etims.driver' => 'vscu']);
    $this->app->forgetInstance(EtimsClient::class);

    expect(app(EtimsClient::class))->toBeInstanceOf(VscuEtimsClient::class);
});

it('signs a sale locally through the VSCU stub without HTTP', function (): void {
    config(['vanadi-etims.driver' => 'vscu']);
    $this->app->forgetInstance(EtimsClient::class);

    /** @var VscuEtimsClient $client */
    $client = app(EtimsClient::class);

    $payload = new FiscalPayload(
        traderInvoiceNo: '42',
        sellerPin: 'P051234567A',
        branchId: '00',
        buyerPin: null,
        buyerName: 'Walk-in',
        receiptType: 'S',
        salesDate: '20260316',
        amountUntaxed: '1000.00',
        amountTax: '160.00',
        amountTotal: '1160.00',
        items: [],
    );

    $result = $client->submitSale($payload, new OscuCredentials(
        tin: 'P051234567A',
        bhfId: '00',
        cmcKey: 'unused-for-local-sign',
    ));

    expect($result->successful)->toBeTrue()
        ->and($result->cuInvoiceNo)->toStartWith('VSCU')
        ->and($result->raw['driver'] ?? null)->toBe('vscu')
        ->and($result->raw['signer'] ?? null)->toBe('stub');
});

it('fiscalizes a posted invoice via the VSCU stub driver', function (): void {
    config([
        'vanadi-etims.driver' => 'vscu',
        'vanadi-etims.queue' => false,
        'vanadi-etims.require_synced_items' => false,
    ]);
    $this->app->forgetInstance(EtimsClient::class);

    $company = Company::query()->create([
        'name' => 'VSCU Stub Co',
        'currency' => 'KES',
    ]);
    app(ChartInstaller::class)->install($company, 'ke');
    $company->refresh()->forceFill([
        'kra_pin' => 'P051234567A',
        'etims_branch_id' => '00',
        'etims_device_serial' => 'VSCU-DEV-1',
    ])->save();

    $init = app(DeviceInitService::class)->initialize($company->fresh());
    expect($init->successful)->toBeTrue()
        ->and($init->sdcId)->toBe('VSCUSTUB001');

    $partner = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'Buyer',
        'is_customer' => true,
    ]);

    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Widget',
        'list_price' => '1000',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
    ]);
    $product->forceFill([
        'etims_item_cd' => 'KE1NTXU0000001',
        'etims_item_cls_cd' => '99000000',
        'etims_pkg_unit_cd' => 'NT',
        'etims_qty_unit_cd' => 'U',
    ])->save();

    $invoice = app(PostMoveService::class)->post(
        app(InvoiceFactory::class)->draft($company->fresh(), $partner, [
            ['product' => $product->fresh(), 'quantity' => 1, 'price_unit' => '1000'],
        ])
    );

    $submission = app(FiscalizeMove::class)->queue($invoice);

    expect($submission)->not->toBeNull()
        ->and($submission->status)->toBe(SubmissionStatus::Signed)
        ->and($submission->last_error)->toBeNull();

    $invoice->refresh();
    expect($invoice->etims_cu_invoice_no)->toStartWith('VSCU')
        ->and($invoice->etims_state)->toBe('signed');
});
