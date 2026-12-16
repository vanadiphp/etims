<?php

declare(strict_types=1);

namespace Vanadi\Etims\Services;

use RuntimeException;
use Vanadi\Account\Enums\DisplayType;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Models\Move;
use Vanadi\Account\Support\Money;
use Vanadi\Etims\Support\FiscalPayload;

final class FiscalPayloadFactory
{
    public function fromMove(Move $move, int $invcNo): FiscalPayload
    {
        $move->loadMissing(['company', 'partner', 'lines.taxes', 'lines.product', 'reversedEntry']);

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
            $product = $line->product;
            $taxbl = Money::round((string) $line->price_subtotal);
            $tot = Money::round((string) $line->price_total);
            $taxAmt = Money::round(Money::sub($tot, $taxbl));

            $items[] = [
                'itemSeq' => $seq++,
                'itemCd' => $product?->etims_item_cd ?: ('ITEM'.$line->product_id),
                'itemClsCd' => $product?->etims_item_cls_cd ?: '99000000',
                'itemNm' => $line->name ?: $product?->name,
                'pkgUnitCd' => $product?->etims_pkg_unit_cd ?: 'NT',
                'pkg' => 1,
                'qtyUnitCd' => $product?->etims_qty_unit_cd ?: 'U',
                'qty' => (string) $line->quantity,
                'prc' => Money::round((string) $line->price_unit),
                'taxblAmt' => $taxbl,
                'taxAmt' => $taxAmt,
                'totAmt' => $tot,
                'taxTyCd' => $tax?->external_code ?: 'B',
                'dcRt' => 0,
                'dcAmt' => 0,
            ];
        }

        $orgInvc = 0;
        if ($move->move_type === MoveType::OutRefund && $move->reversedEntry?->etims_invc_no) {
            $orgInvc = (int) $move->reversedEntry->etims_invc_no;
        }

        return new FiscalPayload(
            traderInvoiceNo: (string) $invcNo,
            sellerPin: $pin,
            branchId: $branch,
            buyerPin: $move->partner?->kra_pin,
            buyerName: $move->partner?->name ?? 'Cash Customer',
            receiptType: $move->move_type === MoveType::OutRefund ? 'R' : 'S',
            salesDate: ($move->invoice_date ?? $move->date)->format('Y-m-d'),
            amountUntaxed: Money::round((string) $move->amount_untaxed),
            amountTax: Money::round((string) $move->amount_tax),
            amountTotal: Money::round((string) $move->amount_total),
            items: $items,
            currency: $move->currency,
            originalInvoiceNo: $orgInvc,
            refundReasonCode: $move->move_type === MoveType::OutRefund
                ? (string) config('vanadi-etims.refund_reason_code', '01')
                : null,
        );
    }
}
