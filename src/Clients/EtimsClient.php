<?php

declare(strict_types=1);

namespace Vanadi\Etims\Clients;

use Vanadi\Etims\Support\FiscalPayload;
use Vanadi\Etims\Support\FiscalResult;

interface EtimsClient
{
    public function submitSale(FiscalPayload $payload): FiscalResult;
}
