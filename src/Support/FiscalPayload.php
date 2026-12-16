<?php

declare(strict_types=1);

namespace Vanadi\Etims\Support;

final class FiscalPayload
{
    /**
     * @param  list<array<string, mixed>>  $items
     */
    public function __construct(
        public readonly string $traderInvoiceNo,
        public readonly string $sellerPin,
        public readonly string $branchId,
        public readonly ?string $buyerPin,
        public readonly string $buyerName,
        public readonly string $receiptType,
        public readonly string $salesDate,
        public readonly string $amountUntaxed,
        public readonly string $amountTax,
        public readonly string $amountTotal,
        public readonly array $items,
        public readonly string $currency = 'KES',
        public readonly int $originalInvoiceNo = 0,
        public readonly string $paymentTypeCode = '01',
        public readonly ?string $refundReasonCode = null,
    ) {}
}
