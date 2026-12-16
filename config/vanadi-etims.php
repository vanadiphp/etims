<?php

declare(strict_types=1);

return [
    'enabled' => env('VANADI_ETIMS_ENABLED', true),

    /*
    | mock — never calls KRA; returns deterministic CU data
    | live — HTTP OSCU (selectInitOsdcInfo + saveTrnsSalesOsdc)
    */
    'driver' => env('VANADI_ETIMS_DRIVER', 'mock'),

    'queue' => env('VANADI_ETIMS_QUEUE', true),

    /*
    | Optional fallback CMC key when company.etims_cmc_key is empty.
    | Prefer storing the key on the company after device init.
    */
    'cmc_key' => env('VANADI_ETIMS_CMC_KEY'),

    'refund_reason_code' => env('VANADI_ETIMS_REFUND_REASON', '01'),

    'http' => [
        'base_url' => env('VANADI_ETIMS_BASE_URL', 'https://etims-api-sbx.kra.go.ke/etims-api'),
        'timeout' => (int) env('VANADI_ETIMS_TIMEOUT', 30),
    ],
];
