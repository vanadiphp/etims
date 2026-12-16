<?php

declare(strict_types=1);

namespace Vanadi\Etims\Support;

final class OscuCredentials
{
    public function __construct(
        public readonly string $tin,
        public readonly string $bhfId,
        public readonly string $cmcKey,
        public readonly ?string $sdcId = null,
        public readonly ?string $deviceSerial = null,
    ) {}
}
