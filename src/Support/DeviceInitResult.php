<?php

declare(strict_types=1);

namespace Vanadi\Etims\Support;

final class DeviceInitResult
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public readonly bool $successful,
        public readonly ?string $cmcKey = null,
        public readonly ?string $sdcId = null,
        public readonly ?string $mrcNo = null,
        public readonly ?string $tradeName = null,
        public readonly ?string $branchName = null,
        public readonly ?string $error = null,
        public readonly array $raw = [],
    ) {}

    /**
     * @param  array<string, mixed>  $raw
     */
    public static function ok(
        string $cmcKey,
        ?string $sdcId,
        ?string $mrcNo,
        ?string $tradeName,
        ?string $branchName,
        array $raw = [],
    ): self {
        return new self(
            successful: true,
            cmcKey: $cmcKey,
            sdcId: $sdcId,
            mrcNo: $mrcNo,
            tradeName: $tradeName,
            branchName: $branchName,
            raw: $raw,
        );
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    public static function fail(string $error, array $raw = []): self
    {
        return new self(successful: false, error: $error, raw: $raw);
    }
}
