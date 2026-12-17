<?php

declare(strict_types=1);

use Vanadi\Etims\Support\FiscalPayload;
use Vanadi\Etims\Support\OscuCredentials;
use Vanadi\Etims\Support\OscuSalesRequestBuilder;

it('maps fiscal payload to OSCU saveTrnsSalesOsdc body with tax buckets', function (): void {
    $payload = new FiscalPayload(
        traderInvoiceNo: '42',
        sellerPin: 'P051234567A',
        branchId: '00',
        buyerPin: 'P059999999Z',
        buyerName: 'Buyer Ltd',
        receiptType: 'S',
        salesDate: '2026-03-01',
        amountUntaxed: '1000',
        amountTax: '160',
        amountTotal: '1160',
        items: [
            [
                'itemSeq' => 1,
                'itemCd' => 'KE1ITEM001',
                'itemClsCd' => '5059690800',
                'itemNm' => 'Widget',
                'taxTyCd' => 'B',
                'taxblAmt' => '1000',
                'taxAmt' => '160',
                'totAmt' => '1160',
                'prc' => '1000',
                'qty' => 1,
            ],
        ],
    );

    $creds = new OscuCredentials(tin: 'P051234567A', bhfId: '00', cmcKey: 'cmc');
    $body = (new OscuSalesRequestBuilder)->build($payload, $creds, 'test-reg');

    expect($body['tin'])->toBe('P051234567A')
        ->and($body['trdInvcNo'])->toBe('42')
        ->and($body['salesDt'])->toBe('20260301')
        ->and($body['taxblAmtB'])->toBe(1000.0)
        ->and($body['taxAmtB'])->toBe(160.0)
        ->and($body['totAmt'])->toBe(1160.0)
        ->and($body['itemList'])->toHaveCount(1)
        ->and($body['regrId'])->toBe('test-reg');
});

it('adds refund fields when receipt type is credit note', function (): void {
    $payload = new FiscalPayload(
        traderInvoiceNo: '7',
        sellerPin: 'P051234567A',
        branchId: '00',
        buyerPin: null,
        buyerName: 'Walk-in',
        receiptType: 'R',
        salesDate: '2026-03-02',
        amountUntaxed: '100',
        amountTax: '16',
        amountTotal: '116',
        items: [
            ['taxTyCd' => 'B', 'taxblAmt' => '100', 'taxAmt' => '16', 'totAmt' => '116', 'itemCd' => 'X', 'itemNm' => 'X'],
        ],
        originalInvoiceNo: 3,
        refundReasonCode: '02',
    );

    $creds = new OscuCredentials(tin: 'P051234567A', bhfId: '00', cmcKey: 'cmc');
    $body = (new OscuSalesRequestBuilder)->build($payload, $creds);

    expect($body['rcptTyCd'])->toBe('R')
        ->and($body['orgInvcNo'])->toBe(3)
        ->and($body['rfdRsnCd'])->toBe('02')
        ->and($body)->toHaveKey('rfdDt');
});
