<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Vanadi\Account\Models\Company;
use Vanadi\Etims\Clients\EtimsClient;
use Vanadi\Etims\Clients\LiveEtimsClient;
use Vanadi\Etims\Services\DeviceInitService;
use Vanadi\Etims\Support\FiscalPayload;
use Vanadi\Etims\Support\OscuCredentials;

it('initialises a device via selectInitOsdcInfo and stores cmcKey', function (): void {
    Http::fake([
        '*/selectInitOsdcInfo' => Http::response([
            'resultCd' => '000',
            'resultMsg' => 'Successful',
            'data' => [
                'info' => [
                    'cmcKey' => 'abc123cmc',
                    'sdcId' => 'KRACU0001',
                    'mrcNo' => 'MRC1',
                    'taxprNm' => 'Nairobi Traders',
                    'bhfNm' => 'HQ',
                ],
            ],
        ]),
    ]);

    $this->app->instance(EtimsClient::class, new LiveEtimsClient);

    $company = Company::query()->create([
        'name' => 'Nairobi Traders',
        'currency' => 'KES',
    ]);
    $company->forceFill([
        'kra_pin' => 'P051234567A',
        'etims_branch_id' => '00',
        'etims_device_serial' => 'DEV-001',
    ])->save();

    $result = app(DeviceInitService::class)->initialize($company->fresh());

    expect($result->successful)->toBeTrue()
        ->and($result->cmcKey)->toBe('abc123cmc');

    $company->refresh();
    expect($company->etims_cmc_key)->toBe('abc123cmc')
        ->and($company->etims_sdc_id)->toBe('KRACU0001');
});

it('submits a sale via saveTrnsSalesOsdc and maps CU fields', function (): void {
    Http::fake([
        '*/saveTrnsSalesOsdc' => Http::response([
            'resultCd' => '000',
            'resultMsg' => 'Successful',
            'data' => [
                'curRcptNo' => 87,
                'totRcptNo' => 1042,
                'intrlData' => 'INTERNALDATA01',
                'rcptSign' => 'RECEIPTSIGN01',
                'sdcDateTime' => '20260723143002',
            ],
        ]),
    ]);

    $client = new LiveEtimsClient;
    $payload = new FiscalPayload(
        traderInvoiceNo: '42',
        sellerPin: 'P051234567A',
        branchId: '00',
        buyerPin: null,
        buyerName: 'Cash',
        receiptType: 'S',
        salesDate: '2026-07-23',
        amountUntaxed: '1000.00',
        amountTax: '160.00',
        amountTotal: '1160.00',
        items: [[
            'itemSeq' => 1,
            'itemCd' => 'KE1NTXU0000001',
            'itemClsCd' => '5059690800',
            'itemNm' => 'Service',
            'qty' => 1,
            'prc' => '1000',
            'taxblAmt' => '1000.00',
            'taxAmt' => '160.00',
            'totAmt' => '1160.00',
            'taxTyCd' => 'B',
        ]],
    );

    $result = $client->submitSale($payload, new OscuCredentials(
        tin: 'P051234567A',
        bhfId: '00',
        cmcKey: 'test-cmc',
        sdcId: 'KRACU0001',
    ));

    expect($result->successful)->toBeTrue()
        ->and($result->cuInvoiceNo)->toBe('KRACU0001/87')
        ->and($result->receiptNo)->toBe('87')
        ->and($result->signature)->toBe('RECEIPTSIGN01')
        ->and($result->qrCode)->toContain('etims-sbx.kra.go.ke');

    Http::assertSent(function ($request) {
        return str_contains($request->url(), 'saveTrnsSalesOsdc')
            && $request->hasHeader('cmcKey', 'test-cmc')
            && ($request['invcNo'] ?? null) === 42
            && ($request['rcptTyCd'] ?? null) === 'S';
    });
});
