<?php

declare(strict_types=1);

namespace Vanadi\Etims\Clients;

use RuntimeException;
use Vanadi\Etims\Support\FiscalPayload;
use Vanadi\Etims\Support\FiscalResult;

/**
 * Scaffold for OSCU HTTP. Wire credentials and payload mapping before production use.
 */
final class LiveEtimsClient implements EtimsClient
{
    public function submitSale(FiscalPayload $payload): FiscalResult
    {
        throw new RuntimeException(
            'Live EtimsClient is not configured yet. Set VANADI_ETIMS_DRIVER=mock or implement OSCU HTTP mapping.'
        );
    }
}
