<?php

declare(strict_types=1);

namespace Vanadi\Etims\Support;

use Vanadi\Etims\Contracts\LocalSigner;

/**
 * Deterministic local signer for the VSCU driver stub.
 *
 * Not a KRA-approved VSCU. Do not use receipts in production or TIS certification runs.
 */
final class StubLocalSigner implements LocalSigner
{
    public function signSale(FiscalPayload $payload, OscuCredentials $credentials): FiscalResult
    {
        $material = implode('|', [
            $credentials->tin,
            $credentials->bhfId,
            $payload->traderInvoiceNo,
            $payload->amountTotal,
            $payload->receiptType,
        ]);

        $signature = strtoupper(substr(hash('sha256', 'vscu-stub|'.$material), 0, 40));
        $internal = strtoupper(substr(hash('sha256', 'vscu-internal|'.$material), 0, 40));
        $cu = 'VSCU'.str_pad((string) $payload->traderInvoiceNo, 8, '0', STR_PAD_LEFT);
        $receipt = 'VR'.$payload->traderInvoiceNo;
        $qr = sprintf(
            'https://etims.kra.go.ke/common/link/etims/receipt/indexEtimsReceiptData?Data=%s%s%s',
            $credentials->tin,
            $credentials->bhfId,
            $signature,
        );

        return FiscalResult::ok($cu, $receipt, $signature, $internal, $qr, [
            'driver' => 'vscu',
            'signer' => 'stub',
            'warning' => 'StubLocalSigner is not a certified VSCU.',
            'invcNo' => $payload->traderInvoiceNo,
        ]);
    }
}
