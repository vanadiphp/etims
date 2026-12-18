<?php

declare(strict_types=1);

namespace Vanadi\Etims\Support;

use RuntimeException;

final class MissingEtimsCredentialsException extends RuntimeException
{
    public static function kraPin(): self
    {
        return new self('Company KRA PIN is required for eTIMS. Open eTIMS → Company settings to set it.');
    }

    public static function deviceSerial(): self
    {
        return new self('Device serial (dvcSrlNo) is required for OSCU init. Open eTIMS → Company settings to set it.');
    }
}
