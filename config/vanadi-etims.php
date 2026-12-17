<?php

declare(strict_types=1);

return [
    'enabled' => env('VANADI_ETIMS_ENABLED', true),

    /*
    | mock — never calls KRA; returns deterministic CU data (CI default)
    | live — HTTP OSCU (selectInitOsdcInfo + saveTrnsSalesOsdc)
    | vscu — local signer stub (StubLocalSigner); NOT a certified VSCU — see docs/VSCU.md
    */
    'driver' => env('VANADI_ETIMS_DRIVER', 'mock'),

    'queue' => env('VANADI_ETIMS_QUEUE', true),

    /*
    | When true, FiscalizePostedMove listens for Vanadi\Account\Events\MovePosted
    | and enqueues OSCU submit for customer invoices/refunds.
    */
    'auto_fiscalize' => env('VANADI_ETIMS_AUTO_FISCALIZE', false),

    /*
    | Optional fallback CMC key when company.etims_cmc_key is empty.
    | Prefer storing the key on the company after device init.
    */
    'cmc_key' => env('VANADI_ETIMS_CMC_KEY'),

    'refund_reason_code' => env('VANADI_ETIMS_REFUND_REASON', '01'),

    /*
    | When true, fiscalize refuses moves whose products lack item/class codes.
    */
    'require_synced_items' => env('VANADI_ETIMS_REQUIRE_SYNCED_ITEMS', true),

    /*
    | When true, also require products.etims_synced_at (saveItem completed).
    */
    'require_item_synced_at' => env('VANADI_ETIMS_REQUIRE_ITEM_SYNCED_AT', false),

    'require_org_invc_on_refund' => env('VANADI_ETIMS_REQUIRE_ORG_INVC', true),

    'http' => [
        'base_url' => env('VANADI_ETIMS_BASE_URL', 'https://etims-api-sbx.kra.go.ke/etims-api'),
        'timeout' => (int) env('VANADI_ETIMS_TIMEOUT', 30),
    ],
];
