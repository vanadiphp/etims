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
}
