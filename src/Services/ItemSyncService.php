<?php

declare(strict_types=1);

namespace Vanadi\Etims\Services;

use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Product;
use Vanadi\Etims\Clients\EtimsClient;
use Vanadi\Etims\Models\EtimsItemClassification;
use Vanadi\Etims\Support\CredentialsResolver;
use Vanadi\Etims\Support\MissingEtimsCredentialsException;

final class ItemSyncService
{
    public function __construct(
        private readonly EtimsClient $client,
        private readonly CredentialsResolver $credentials,
    ) {}

    /**
     * Cache KRA item classification codes for the company.
     *
     * @return array{synced: int, error?: string}
     */
    public function syncClassifications(Company $company, string $lastReqDt = '20160101000000'): array
    {
        try {
            $creds = $this->credentials->forCompany($company);
        } catch (MissingEtimsCredentialsException $e) {
            return ['synced' => 0, 'error' => $e->getMessage()];
        }

        $result = $this->client->selectItemClassifications($creds, $lastReqDt);

        if (! ($result['successful'] ?? false)) {
            return ['synced' => 0, 'error' => $result['error'] ?? 'Classification sync failed'];
        }

        $count = 0;
        foreach ($result['items'] as $row) {
            $code = (string) ($row['itemClsCd'] ?? '');
            if ($code === '') {
                continue;
            }

            EtimsItemClassification::query()->updateOrCreate(
                [
                    'company_id' => $company->id,
                    'item_cls_cd' => $code,
                ],
                [
                    'item_cls_nm' => $row['itemClsNm'] ?? null,
                    'item_cls_lvl' => isset($row['itemClsLvl']) ? (int) $row['itemClsLvl'] : null,
                    'tax_ty_cd' => $row['taxTyCd'] ?? null,
                    'use_yn' => ($row['useYn'] ?? 'Y') === 'Y',
                ],
            );
            $count++;
        }

        return ['synced' => $count];
    }

    /**
     * Register a Vanadi product with KRA saveItem.
     *
     * @return array{successful: bool, error?: string, raw?: array<string, mixed>}
     */
    public function syncProduct(Product $product): array
    {
        $product->loadMissing('company', 'saleTax');
        $company = $product->company;

        try {
            $creds = $this->credentials->forCompany($company);
        } catch (MissingEtimsCredentialsException $e) {
            return ['successful' => false, 'error' => $e->getMessage()];
        }

        $itemCd = $product->etims_item_cd ?: ('KE1NTXU'.str_pad((string) $product->id, 7, '0', STR_PAD_LEFT));
        $payload = [
            'itemCd' => $itemCd,
            'itemClsCd' => $product->etims_item_cls_cd ?: '99000000',
            'itemTyCd' => $product->etims_product_type ?: '2',
            'itemNm' => $product->name,
            'orgnNatCd' => $product->etims_origin_country ?: 'KE',
            'pkgUnitCd' => $product->etims_pkg_unit_cd ?: 'NT',
            'qtyUnitCd' => $product->etims_qty_unit_cd ?: 'U',
            'taxTyCd' => $product->saleTax?->external_code ?: 'B',
            'dftPrc' => (float) $product->list_price,
            'useYn' => $product->active ? 'Y' : 'N',
            'regrId' => 'vanadi',
            'regrNm' => 'vanadi',
            'modrId' => 'vanadi',
            'modrNm' => 'vanadi',
        ];

        $result = $this->client->saveItem($payload, $creds);

        if ($result['successful'] ?? false) {
            $product->forceFill([
                'etims_item_cd' => $itemCd,
                'etims_synced_at' => now(),
            ])->save();
        }

        return $result;
    }
}
