<?php

declare(strict_types=1);

return [
    'enabled' => env('VANADI_ETIMS_ENABLED', true),

    /*
    | mock — never calls KRA; returns deterministic CU data
    | live — HTTP client (scaffold; requires credentials)
    */
    'driver' => env('VANADI_ETIMS_DRIVER', 'mock'),

    'queue' => env('VANADI_ETIMS_QUEUE', true),

    'http' => [
        'base_url' => env('VANADI_ETIMS_BASE_URL', 'https://etims-api-sbx.kra.go.ke/etims-api'),
        'timeout' => 30,
    ],
];
