<?php

declare(strict_types=1);

namespace Vanadi\Etims\Contracts;

use Vanadi\Etims\Support\FiscalPayload;
use Vanadi\Etims\Support\FiscalResult;
use Vanadi\Etims\Support\OscuCredentials;

/**
 * Local receipt signer for VSCU-style deployments.
 *
 * Real VSCU hardware/software would hold device keys and issue CU data offline.
 * The default stub produces deterministic non-production signatures for wiring tests.
 */
interface LocalSigner
{
    public function signSale(FiscalPayload $payload, OscuCredentials $credentials): FiscalResult;
}
