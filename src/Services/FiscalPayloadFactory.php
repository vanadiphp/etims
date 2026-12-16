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
    public function __construct(
        private readonly CatalogueGate $gate = new CatalogueGate,
    ) {}

    public function fromMove(Move $move, int $invcNo): FiscalPayload
    {
        $move->loadMissing(['company', 'partner', 'lines.taxes', 'lines.product', 'reversedEntry']);

        $this->gate->assertReady($move);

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

            // Prefer recomputed tot = taxbl + tax for OSCU arithmetic.
            $tot = Money::round(Money::add($taxbl, $taxAmt));

            $items[] = [
                'itemSeq' => $seq++,
                'itemCd' => (string) $product?->etims_item_cd,
                'itemClsCd' => (string) ($product?->etims_item_cls_cd ?: throw new RuntimeException('itemClsCd required')),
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

        $items = $this->gate->normalizeItemAmounts($items);

        $orgInvc = 0;
        if ($move->move_type === MoveType::OutRefund) {
            $orgInvc = (int) ($move->reversedEntry?->etims_invc_no
                ?? $move->etims_org_invc_no
                ?? 0);
            if ($orgInvc <= 0 && config('vanadi-etims.require_org_invc_on_refund', true)) {
                throw new RuntimeException('Credit note requires original eTIMS invc number (orgInvcNo).');
            }
        }

        $amountUntaxed = '0';
        $amountTax = '0';
        $amountTotal = '0';
        foreach ($items as $item) {
            $amountUntaxed = Money::add($amountUntaxed, (string) $item['taxblAmt']);
            $amountTax = Money::add($amountTax, (string) $item['taxAmt']);
            $amountTotal = Money::add($amountTotal, (string) $item['totAmt']);
        }

        return new FiscalPayload(
            traderInvoiceNo: (string) $invcNo,
            sellerPin: $pin,
            branchId: $branch,
            buyerPin: $move->partner?->kra_pin,
            buyerName: $move->partner?->name ?? 'Cash Customer',
            receiptType: $move->move_type === MoveType::OutRefund ? 'R' : 'S',
            salesDate: ($move->invoice_date ?? $move->date)->format('Y-m-d'),
            amountUntaxed: Money::round($amountUntaxed),
            amountTax: Money::round($amountTax),
            amountTotal: Money::round($amountTotal),
            items: $items,
            currency: $move->currency,
            originalInvoiceNo: $orgInvc,
            refundReasonCode: $move->move_type === MoveType::OutRefund
                ? (string) ($move->etims_refund_reason ?? config('vanadi-etims.refund_reason_code', '01'))
                : null,
        );
    }
}
