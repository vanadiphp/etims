<?php

declare(strict_types=1);

namespace Vanadi\Etims\Services;

use RuntimeException;
use Vanadi\Account\Enums\DisplayType;
use Vanadi\Account\Models\Move;
use Vanadi\Account\Support\Money;

/**
 * Validates products on a move are ready for OSCU saveTrnsSalesOsdc.
 */
final class CatalogueGate
{
    public function assertReady(Move $move): void
    {
        if (! config('vanadi-etims.require_synced_items', true)) {
            return;
        }

        $move->loadMissing('lines.product');
        $errors = [];

        foreach ($move->lines as $line) {
            if ($line->display_type !== DisplayType::Product) {
                continue;
            }

            $product = $line->product;
            if ($product === null) {
                $errors[] = "Line [{$line->name}] has no product.";

                continue;
            }

            if (blank($product->etims_item_cd)) {
                $errors[] = "Product [{$product->name}] missing etims_item_cd.";
            }

            if (blank($product->etims_item_cls_cd)) {
                $errors[] = "Product [{$product->name}] missing etims_item_cls_cd.";
            }

            if (config('vanadi-etims.require_item_synced_at', false) && blank($product->etims_synced_at)) {
                $errors[] = "Product [{$product->name}] not synced to eTIMS (saveItem).";
            }
        }

        if ($errors !== []) {
            throw new RuntimeException('eTIMS catalogue gate: '.implode(' ', $errors));
        }
    }

    /**
     * Recompute line taxbl/tax/tot with 2dp half-up and ensure taxbl+tax=tot.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    public function normalizeItemAmounts(array $items): array
    {
        $out = [];
        foreach ($items as $item) {
            $taxbl = Money::round((string) ($item['taxblAmt'] ?? '0'));
            $taxAmt = Money::round((string) ($item['taxAmt'] ?? '0'));
            $tot = Money::round(Money::add($taxbl, $taxAmt));
            $item['taxblAmt'] = $taxbl;
            $item['taxAmt'] = $taxAmt;
            $item['totAmt'] = $tot;
            $item['prc'] = Money::round((string) ($item['prc'] ?? '0'));
            $out[] = $item;
        }

        return $out;
    }
}
