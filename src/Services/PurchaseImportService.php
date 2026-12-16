<?php

declare(strict_types=1);

namespace Vanadi\Etims\Services;

use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Move;
use Vanadi\Account\Models\Partner;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Services\InvoiceFactory;
use Vanadi\Etims\Clients\EtimsClient;
use Vanadi\Etims\Support\CredentialsResolver;

/**
 * Pull supplier invoices from OSCU and draft Vanadi vendor bills (stub mapping).
 */
final class PurchaseImportService
{
    public function __construct(
        private readonly EtimsClient $client,
        private readonly CredentialsResolver $credentials,
        private readonly InvoiceFactory $invoices,
    ) {}

    /**
     * @return array{imported: int, drafts: list<int>, error?: string}
     */
    public function importDraftBills(Company $company, string $lastReqDt = '20160101000000'): array
    {
        $creds = $this->credentials->forCompany($company);
        $result = $this->client->selectPurchaseSales($creds, $lastReqDt);

        if (! ($result['successful'] ?? false)) {
            return ['imported' => 0, 'drafts' => [], 'error' => $result['error'] ?? 'Purchase fetch failed'];
        }

        $draftIds = [];
        $skipped = 0;
        foreach ($result['sales'] as $sale) {
            $ref = 'eTIMS '.$sale['spplrTin'].'/'.$sale['spplrInvcNo'];
            if (Move::query()->where('company_id', $company->id)->where('ref', $ref)->exists()) {
                $skipped++;

                continue;
            }

            $partner = $this->resolvePartner($company, $sale);
            $lines = [];
            foreach ($sale['itemList'] ?? [] as $item) {
                $product = $this->resolveProduct($company, $item);
                $lines[] = [
                    'product' => $product,
                    'quantity' => $item['qty'] ?? 1,
                    'price_unit' => (string) ($item['prc'] ?? $item['taxblAmt'] ?? 0),
                ];
            }

            if ($lines === []) {
                continue;
            }

            $salesDt = (string) ($sale['salesDt'] ?? '');
            $date = strlen($salesDt) === 8
                ? substr($salesDt, 0, 4).'-'.substr($salesDt, 4, 2).'-'.substr($salesDt, 6, 2)
                : null;

            $move = $this->invoices->draft($company, $partner, $lines, MoveType::InInvoice, date: $date);
            $move->forceFill(['ref' => $ref])->save();
            $draftIds[] = $move->id;
        }

        return ['imported' => count($draftIds), 'drafts' => $draftIds, 'skipped' => $skipped];
    }

    /**
     * @param  array<string, mixed>  $sale
     */
    private function resolvePartner(Company $company, array $sale): Partner
    {
        $tin = (string) ($sale['spplrTin'] ?? '');
        $name = (string) ($sale['spplrNm'] ?? 'eTIMS Supplier');

        $query = Partner::query()->where('company_id', $company->id);
        if ($tin !== '' && \Illuminate\Support\Facades\Schema::hasColumn((new Partner)->getTable(), 'kra_pin')) {
            $existing = (clone $query)->where('kra_pin', $tin)->first();
            if ($existing) {
                return $existing;
            }
        }

        $partner = Partner::query()->create([
            'company_id' => $company->id,
            'name' => $name,
            'is_supplier' => true,
            'is_customer' => false,
        ]);

        if ($tin !== '' && \Illuminate\Support\Facades\Schema::hasColumn($partner->getTable(), 'kra_pin')) {
            $partner->forceFill(['kra_pin' => $tin])->save();
        }

        return $partner;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function resolveProduct(Company $company, array $item): Product
    {
        $name = (string) ($item['itemNm'] ?? 'Imported item');
        $code = isset($item['itemCd']) ? (string) $item['itemCd'] : null;

        if ($code) {
            $existing = Product::query()
                ->where('company_id', $company->id)
                ->where(function ($q) use ($code): void {
                    $q->where('default_code', $code);
                    if (\Illuminate\Support\Facades\Schema::hasColumn((new Product)->getTable(), 'etims_item_cd')) {
                        $q->orWhere('etims_item_cd', $code);
                    }
                })
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        $product = Product::query()->create([
            'company_id' => $company->id,
            'name' => $name,
            'default_code' => $code,
            'list_price' => (string) ($item['prc'] ?? 0),
            'standard_price' => (string) ($item['prc'] ?? 0),
            'purchase_tax_id' => $company->default_purchase_tax_id,
            'expense_account_id' => $company->expense_account_id,
            'active' => true,
        ]);

        if ($code && \Illuminate\Support\Facades\Schema::hasColumn($product->getTable(), 'etims_item_cd')) {
            $product->forceFill(['etims_item_cd' => $code])->save();
        }

        return $product;
    }
}
