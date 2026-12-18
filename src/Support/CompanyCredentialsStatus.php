<?php

declare(strict_types=1);

namespace Vanadi\Etims\Support;

use Vanadi\Account\Models\Company;

final class CompanyCredentialsStatus
{
    public static function hasKraPin(Company $company): bool
    {
        return filled($company->kra_pin);
    }

    public static function hasDeviceSerial(Company $company): bool
    {
        return filled($company->etims_device_serial);
    }

    public static function hasCmcKey(Company $company): bool
    {
        return filled($company->etims_cmc_key) || filled(config('vanadi-etims.cmc_key'));
    }

    /**
     * @return list<string>
     */
    public static function blockers(Company $company): array
    {
        $blockers = [];

        if (! self::hasKraPin($company)) {
            $blockers[] = 'KRA PIN is missing';
        }

        if (! self::hasCmcKey($company)) {
            $blockers[] = 'CMC key is missing (run device init)';
        }

        return $blockers;
    }

    public static function isReadyForSync(Company $company): bool
    {
        return self::hasKraPin($company);
    }
}
