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
}
