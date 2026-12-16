<?php

declare(strict_types=1);

use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Partner;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Services\ChartInstaller;
use Vanadi\Account\Services\InvoiceFactory;
use Vanadi\Account\Services\PostMoveService;
use Vanadi\Etims\Clients\EtimsClient;
use Vanadi\Etims\Enums\SubmissionStatus;
use Vanadi\Etims\Services\FiscalizeMove;
use Vanadi\Etims\Services\FiscalPayloadFactory;
use Vanadi\Etims\Support\FiscalPayload;
use Vanadi\Etims\Support\FiscalResult;

it('keeps the move posted when OSCU rejects the sale', function (): void {
    $this->app->instance(EtimsClient::class, new class implements EtimsClient
    {
        public function submitSale(FiscalPayload $payload, \Vanadi\Etims\Support\OscuCredentials $credentials): FiscalResult
        {
            return FiscalResult::fail('KRA rejected: sandbox offline', ['resultCd' => '999']);
        }

        public function initializeDevice(string $tin, string $bhfId, string $deviceSerial): \Vanadi\Etims\Support\DeviceInitResult
        {
            return \Vanadi\Etims\Support\DeviceInitResult::fail('unused');
        }

        public function saveItem(array $item, \Vanadi\Etims\Support\OscuCredentials $credentials): array
        {
            return ['successful' => false, 'raw' => []];
        }

        public function selectItemClassifications(\Vanadi\Etims\Support\OscuCredentials $credentials, string $lastReqDt = '20160101000000'): array
        {
            return ['successful' => false, 'items' => [], 'raw' => []];
        }

        public function selectPurchaseSales(\Vanadi\Etims\Support\OscuCredentials $credentials, string $lastReqDt = '20160101000000'): array
        {
            return ['successful' => false, 'sales' => [], 'raw' => []];
        }

        public function selectCodeList(\Vanadi\Etims\Support\OscuCredentials $credentials, string $lastReqDt = '20160101000000'): array
        {
            return ['successful' => false, 'classes' => [], 'raw' => []];
        }

        public function saveBranchCustomer(array $customer, \Vanadi\Etims\Support\OscuCredentials $credentials): array
        {
            return ['successful' => false, 'raw' => []];
        }
    });

    [$company, $partner, $product] = seededKeCompany();

    $invoice = app(PostMoveService::class)->post(
        app(InvoiceFactory::class)->draft($company, $partner, [
            ['product' => $product, 'quantity' => 1, 'price_unit' => '250'],
        ])
    );

    $submission = app(FiscalizeMove::class)->queue($invoice);

    expect($submission->status)->toBe(SubmissionStatus::Failed)
        ->and($submission->last_error)->toContain('sandbox offline');

    $invoice->refresh();

    expect($invoice->state->value)->toBe('posted')
        ->and($invoice->etims_state)->toBe('failed')
        ->and($invoice->etims_last_error)->toContain('sandbox offline')
        ->and($invoice->etims_cu_invoice_no)->toBeNull();
});

it('fiscalizes a credit note as receipt type R linked to original invc', function (): void {
    [$company, $partner, $product] = seededKeCompany();

    $invoice = app(PostMoveService::class)->post(
        app(InvoiceFactory::class)->draft($company, $partner, [
            ['product' => $product, 'quantity' => 1, 'price_unit' => '400'],
        ])
    );
    app(FiscalizeMove::class)->queue($invoice);
    $invoice->refresh();

    $credit = app(PostMoveService::class)->post(
        app(InvoiceFactory::class)->reverse($invoice->fresh())
    );

    $payload = app(FiscalPayloadFactory::class)->fromMove($credit, 2);
    expect($payload->receiptType)->toBe('R')
        ->and($payload->originalInvoiceNo)->toBe((int) $invoice->etims_invc_no);

    $submission = app(FiscalizeMove::class)->queue($credit);

    expect($submission->status)->toBe(SubmissionStatus::Signed);

    $credit->refresh();

    expect($credit->etims_state)->toBe('signed')
        ->and($credit->etims_cu_invoice_no)->toStartWith('CU');
});

/**
 * @return array{0: Company, 1: Partner, 2: Product}
 */
function seededKeCompany(): array
{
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
        'etims_pkg_unit_cd' => 'NT',
        'etims_qty_unit_cd' => 'U',
    ])->save();

    return [$company->fresh(), $partner->fresh(), $product->fresh()];
}
