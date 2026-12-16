<?php

declare(strict_types=1);

namespace Vanadi\Etims\Support;

final class FiscalResult
{
    public function __construct(
        public readonly bool $successful,
        public readonly ?string $cuInvoiceNo = null,
        public readonly ?string $receiptNo = null,
        public readonly ?string $signature = null,
        public readonly ?string $internalData = null,
        public readonly ?string $qrCode = null,
        public readonly ?string $error = null,
        public readonly array $raw = [],
    ) {}

    public static function ok(
        string $cuInvoiceNo,
        string $receiptNo,
        string $signature,
        string $internalData,
        string $qrCode,
        array $raw = [],
    ): self {
        return new self(
            successful: true,
            cuInvoiceNo: $cuInvoiceNo,
            receiptNo: $receiptNo,
            signature: $signature,
            internalData: $internalData,
            qrCode: $qrCode,
            raw: $raw,
        );
    }

    public static function fail(string $error, array $raw = []): self
    {
        return new self(successful: false, error: $error, raw: $raw);
    }
}
