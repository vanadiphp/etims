<?php

declare(strict_types=1);

namespace Vanadi\Etims\Services;

use RuntimeException;
use Vanadi\Account\Enums\DisplayType;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Models\Move;
use Vanadi\Etims\Support\FiscalPayload;

final class FiscalPayloadFactory
{
    public function fromMove(Move $move, int $invcNo): FiscalPayload
    {
        $move->loadMissing(['company', 'partner', 'lines.taxes', 'lines.product']);

        $company = $move->company;
        $pin = $company->kra_pin ?? throw new RuntimeException('Company KRA PIN is required for eTIMS.');
        $branch = $company->etims_branch_id ?: '00';

        $items = [];
        $seq = 1;
        foreach ($move->lines as $line) {
            if ($line->display_type !== DisplayType::Product) {
                continue;
            }

            $tax = $line->taxes->first();
            $items[] = [
                'itemSeq' => $seq++,
                'itemCd' => $line->product?->etims_item_cd ?: ('ITEM'.$line->product_id),
                'itemNm' => $line->name ?: $line->product?->name,
                'qty' => (string) $line->quantity,
                'prc' => (string) $line->price_unit,
                'taxblAmt' => (string) $line->price_subtotal,
                'taxAmt' => (string) (bcsub((string) $line->price_total, (string) $line->price_subtotal, 6)),
                'totAmt' => (string) $line->price_total,
                'taxTyCd' => $tax?->external_code ?: 'A',
            ];
        }

        return new FiscalPayload(
            traderInvoiceNo: (string) $invcNo,
            sellerPin: $pin,
            branchId: $branch,
            buyerPin: $move->partner?->kra_pin,
            buyerName: $move->partner?->name ?? 'Cash Customer',
            receiptType: $move->move_type === MoveType::OutRefund ? 'R' : 'S',
            salesDate: ($move->invoice_date ?? $move->date)->format('Y-m-d'),
            amountUntaxed: (string) $move->amount_untaxed,
            amountTax: (string) $move->amount_tax,
            amountTotal: (string) $move->amount_total,
            items: $items,
            currency: $move->currency,
        );
    }
}
