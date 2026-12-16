<?php

declare(strict_types=1);

namespace Vanadi\Etims\Clients;

use Vanadi\Etims\Support\DeviceInitResult;
use Vanadi\Etims\Support\FiscalPayload;
use Vanadi\Etims\Support\FiscalResult;
use Vanadi\Etims\Support\OscuCredentials;

interface EtimsClient
{
    public function submitSale(FiscalPayload $payload, OscuCredentials $credentials): FiscalResult;

    public function initializeDevice(string $tin, string $bhfId, string $deviceSerial): DeviceInitResult;

    /**
     * Register a catalogue item with KRA (saveItem).
     *
     * @param  array<string, mixed>  $item
     * @return array{successful: bool, error?: string, raw: array<string, mixed>}
     */
    public function saveItem(array $item, OscuCredentials $credentials): array;

    /**
     * Fetch item classification codes (selectItemClsList).
     *
     * @return array{successful: bool, error?: string, items: list<array<string, mixed>>, raw: array<string, mixed>}
     */
    public function selectItemClassifications(OscuCredentials $credentials, string $lastReqDt = '20160101000000'): array;

    /**
     * Fetch purchases filed against this PIN (selectTrnsPurchaseSalesList).
     *
     * @return array{successful: bool, error?: string, sales: list<array<string, mixed>>, raw: array<string, mixed>}
     */
    public function selectPurchaseSales(OscuCredentials $credentials, string $lastReqDt = '20160101000000'): array;

    /**
     * Fetch code lists (selectCodeList) — tax types, payment types, credit reasons, etc.
     *
     * @return array{successful: bool, error?: string, classes: list<array<string, mixed>>, raw: array<string, mixed>}
     */
    public function selectCodeList(OscuCredentials $credentials, string $lastReqDt = '20160101000000'): array;

    /**
     * Register a customer on the branch (saveBhfCustomer).
     *
     * @param  array<string, mixed>  $customer
     * @return array{successful: bool, error?: string, raw: array<string, mixed>}
     */
    public function saveBranchCustomer(array $customer, OscuCredentials $credentials): array;
}
