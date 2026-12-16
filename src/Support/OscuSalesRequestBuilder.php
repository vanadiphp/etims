<?php

declare(strict_types=1);

namespace Vanadi\Etims\Support;

use Vanadi\Account\Support\Money;

/**
 * Maps FiscalPayload → KRA OSCU saveTrnsSalesOsdc JSON body.
 */
final class OscuSalesRequestBuilder
{
    /**
     * @return array<string, mixed>
     */
    public function build(FiscalPayload $payload, OscuCredentials $credentials, string $registrar = 'vanadi'): array
    {
        $now = now();
        $cfmDt = $now->format('YmdHis');
        $salesDt = str_replace('-', '', $payload->salesDate);

        $buckets = [
            'A' => ['taxbl' => '0', 'tax' => '0', 'rt' => 0],
            'B' => ['taxbl' => '0', 'tax' => '0', 'rt' => 16],
            'C' => ['taxbl' => '0', 'tax' => '0', 'rt' => 0],
            'D' => ['taxbl' => '0', 'tax' => '0', 'rt' => 0],
            'E' => ['taxbl' => '0', 'tax' => '0', 'rt' => 8],
        ];

        $itemList = [];
        foreach ($payload->items as $item) {
            $ty = strtoupper((string) ($item['taxTyCd'] ?? 'B'));
            if (! isset($buckets[$ty])) {
                $ty = 'B';
            }

            $taxbl = Money::round((string) ($item['taxblAmt'] ?? '0'));
            $taxAmt = Money::round((string) ($item['taxAmt'] ?? '0'));
            $tot = Money::round((string) ($item['totAmt'] ?? Money::add($taxbl, $taxAmt)));

            $buckets[$ty]['taxbl'] = Money::add($buckets[$ty]['taxbl'], $taxbl);
            $buckets[$ty]['tax'] = Money::add($buckets[$ty]['tax'], $taxAmt);

            $itemList[] = [
                'itemSeq' => (int) ($item['itemSeq'] ?? count($itemList) + 1),
                'itemCd' => (string) ($item['itemCd'] ?? 'ITEM'),
                'itemClsCd' => (string) ($item['itemClsCd'] ?? '99000000'),
                'itemNm' => (string) ($item['itemNm'] ?? 'Item'),
                'bcd' => $item['bcd'] ?? null,
                'pkgUnitCd' => (string) ($item['pkgUnitCd'] ?? 'NT'),
                'pkg' => (float) ($item['pkg'] ?? 1),
                'qtyUnitCd' => (string) ($item['qtyUnitCd'] ?? 'U'),
                'qty' => (float) ($item['qty'] ?? 1),
                'prc' => (float) Money::round((string) ($item['prc'] ?? '0')),
                'splyAmt' => (float) $taxbl,
                'dcRt' => (float) ($item['dcRt'] ?? 0),
                'dcAmt' => (float) ($item['dcAmt'] ?? 0),
                'taxTyCd' => $ty,
                'taxblAmt' => (float) $taxbl,
                'taxAmt' => (float) $taxAmt,
                'totAmt' => (float) $tot,
            ];
        }

        $invcNo = (int) $payload->traderInvoiceNo;
        $body = [
            'tin' => $credentials->tin,
            'bhfId' => $credentials->bhfId,
            'trdInvcNo' => $payload->traderInvoiceNo,
            'invcNo' => $invcNo,
            'orgInvcNo' => $payload->originalInvoiceNo,
            'custTin' => $payload->buyerPin,
            'custNm' => $payload->buyerName,
            'salesTyCd' => 'N',
            'rcptTyCd' => $payload->receiptType,
            'pmtTyCd' => $payload->paymentTypeCode,
            'salesSttsCd' => '02',
            'cfmDt' => $cfmDt,
            'salesDt' => $salesDt,
            'totItemCnt' => count($itemList),
            'taxblAmtA' => (float) Money::round($buckets['A']['taxbl']),
            'taxblAmtB' => (float) Money::round($buckets['B']['taxbl']),
            'taxblAmtC' => (float) Money::round($buckets['C']['taxbl']),
            'taxblAmtD' => (float) Money::round($buckets['D']['taxbl']),
            'taxblAmtE' => (float) Money::round($buckets['E']['taxbl']),
            'taxRtA' => $buckets['A']['rt'],
            'taxRtB' => $buckets['B']['rt'],
            'taxRtC' => $buckets['C']['rt'],
            'taxRtD' => $buckets['D']['rt'],
            'taxRtE' => $buckets['E']['rt'],
            'taxAmtA' => (float) Money::round($buckets['A']['tax']),
            'taxAmtB' => (float) Money::round($buckets['B']['tax']),
            'taxAmtC' => (float) Money::round($buckets['C']['tax']),
            'taxAmtD' => (float) Money::round($buckets['D']['tax']),
            'taxAmtE' => (float) Money::round($buckets['E']['tax']),
            'totTaxblAmt' => (float) Money::round($payload->amountUntaxed),
            'totTaxAmt' => (float) Money::round($payload->amountTax),
            'totAmt' => (float) Money::round($payload->amountTotal),
            'prchrAcptcYn' => 'N',
            'regrId' => substr($registrar, 0, 20),
            'regrNm' => substr($registrar, 0, 60),
            'modrId' => substr($registrar, 0, 20),
            'modrNm' => substr($registrar, 0, 60),
            'receipt' => [
                'custTin' => $payload->buyerPin,
                'rcptPbctDt' => $cfmDt,
                'trdeNm' => '',
                'adrs' => '',
                'topMsg' => 'Thank you',
                'btmMsg' => '',
                'prchrAcptcYn' => 'N',
            ],
            'itemList' => $itemList,
        ];

        if ($payload->receiptType === 'R') {
            $body['rfdRsnCd'] = $payload->refundReasonCode ?? '01';
            $body['rfdDt'] = $cfmDt;
        }

        return $body;
    }
}
