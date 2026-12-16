<?php

declare(strict_types=1);

namespace Vanadi\Etims\Clients;

use Vanadi\Etims\Support\DeviceInitResult;
use Vanadi\Etims\Support\FiscalPayload;
use Vanadi\Etims\Support\FiscalResult;
use Vanadi\Etims\Support\OscuCredentials;

final class MockEtimsClient implements EtimsClient
{
    public function submitSale(FiscalPayload $payload, OscuCredentials $credentials): FiscalResult
    {
        $cu = 'CU'.str_pad($payload->traderInvoiceNo, 8, '0', STR_PAD_LEFT);
        $receipt = 'R'.$payload->traderInvoiceNo;
        $signature = strtoupper(substr(hash('sha256', $payload->traderInvoiceNo.$payload->amountTotal), 0, 32));
        $internal = strtoupper(substr(hash('sha256', $payload->sellerPin.$payload->traderInvoiceNo), 0, 32));
        $qr = sprintf(
            'https://etims.kra.go.ke/common/link/etims/receipt/indexEtimsReceiptData?Data=%s%s%s',
            $payload->sellerPin,
            $payload->branchId,
            $signature,
        );

        return FiscalResult::ok($cu, $receipt, $signature, $internal, $qr, [
            'driver' => 'mock',
            'invcNo' => $payload->traderInvoiceNo,
            'tin' => $credentials->tin,
        ]);
    }

    public function initializeDevice(string $tin, string $bhfId, string $deviceSerial): DeviceInitResult
    {
        return DeviceInitResult::ok(
            cmcKey: 'mock-cmc-'.substr(hash('sha256', $tin.$bhfId.$deviceSerial), 0, 24),
            sdcId: 'MOCKSDC001',
            mrcNo: 'MOCKMRC001',
            tradeName: 'Mock Trader',
            branchName: 'HQ',
            raw: ['driver' => 'mock', 'dvcSrlNo' => $deviceSerial],
        );
    }

    public function saveItem(array $item, OscuCredentials $credentials): array
    {
        return [
            'successful' => true,
            'raw' => ['driver' => 'mock', 'resultCd' => '000', 'itemCd' => $item['itemCd'] ?? null],
        ];
    }

    public function selectItemClassifications(OscuCredentials $credentials, string $lastReqDt = '20160101000000'): array
    {
        return [
            'successful' => true,
            'items' => [
                [
                    'itemClsCd' => '5059690800',
                    'itemClsNm' => 'Mock classification',
                    'itemClsLvl' => 5,
                    'taxTyCd' => 'B',
                    'useYn' => 'Y',
                ],
                [
                    'itemClsCd' => '99000000',
                    'itemClsNm' => 'General / other',
                    'itemClsLvl' => 3,
                    'taxTyCd' => null,
                    'useYn' => 'Y',
                ],
            ],
            'raw' => ['driver' => 'mock', 'resultCd' => '000'],
        ];
    }

    public function selectPurchaseSales(OscuCredentials $credentials, string $lastReqDt = '20160101000000'): array
    {
        return [
            'successful' => true,
            'sales' => [
                [
                    'spplrTin' => 'P059999999Z',
                    'spplrNm' => 'Mock Supplier',
                    'spplrBhfId' => '00',
                    'spplrInvcNo' => 1,
                    'rcptTyCd' => 'S',
                    'salesDt' => '20260701',
                    'totAmt' => 1160,
                    'totTaxblAmt' => 1000,
                    'totTaxAmt' => 160,
                    'itemList' => [
                        [
                            'itemSeq' => 1,
                            'itemNm' => 'Mock purchased item',
                            'qty' => 1,
                            'prc' => 1000,
                            'taxblAmt' => 1000,
                            'taxAmt' => 160,
                            'totAmt' => 1160,
                            'taxTyCd' => 'B',
                        ],
                    ],
                ],
            ],
            'raw' => ['driver' => 'mock', 'resultCd' => '000'],
        ];
    }

    public function selectCodeList(OscuCredentials $credentials, string $lastReqDt = '20160101000000'): array
    {
        return [
            'successful' => true,
            'classes' => [
                [
                    'cdCls' => '04',
                    'cdClsNm' => 'Taxation Type',
                    'dtlList' => [
                        ['cd' => 'A', 'cdNm' => 'A-Exempt', 'srtOrd' => 1, 'useYn' => 'Y'],
                        ['cd' => 'B', 'cdNm' => 'B-16%', 'srtOrd' => 2, 'useYn' => 'Y'],
                        ['cd' => 'C', 'cdNm' => 'C-Zero', 'srtOrd' => 3, 'useYn' => 'Y'],
                        ['cd' => 'D', 'cdNm' => 'D-NonVAT', 'srtOrd' => 4, 'useYn' => 'Y'],
                        ['cd' => 'E', 'cdNm' => 'E-8%', 'srtOrd' => 5, 'useYn' => 'Y'],
                    ],
                ],
                [
                    'cdCls' => '10',
                    'cdClsNm' => 'Payment Method',
                    'dtlList' => [
                        ['cd' => '01', 'cdNm' => 'Cash', 'srtOrd' => 1, 'useYn' => 'Y'],
                        ['cd' => '02', 'cdNm' => 'Credit', 'srtOrd' => 2, 'useYn' => 'Y'],
                    ],
                ],
                [
                    'cdCls' => '16',
                    'cdClsNm' => 'Credit Note Reason',
                    'dtlList' => [
                        ['cd' => '01', 'cdNm' => 'Missing Quantity', 'srtOrd' => 1, 'useYn' => 'Y'],
                        ['cd' => '02', 'cdNm' => 'Missing Item', 'srtOrd' => 2, 'useYn' => 'Y'],
                        ['cd' => '03', 'cdNm' => 'Damaged', 'srtOrd' => 3, 'useYn' => 'Y'],
                        ['cd' => '04', 'cdNm' => 'Warranty', 'srtOrd' => 4, 'useYn' => 'Y'],
                        ['cd' => '05', 'cdNm' => 'Wrong PIN', 'srtOrd' => 5, 'useYn' => 'Y'],
                        ['cd' => '06', 'cdNm' => 'Wrong Amount', 'srtOrd' => 6, 'useYn' => 'Y'],
                    ],
                ],
            ],
            'raw' => ['driver' => 'mock', 'resultCd' => '000'],
        ];
    }

    public function saveBranchCustomer(array $customer, OscuCredentials $credentials): array
    {
        return [
            'successful' => true,
            'raw' => ['driver' => 'mock', 'resultCd' => '000', 'custTin' => $customer['custTin'] ?? null],
        ];
    }
}
