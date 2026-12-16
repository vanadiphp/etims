<?php

declare(strict_types=1);

namespace Vanadi\Etims\Support;

use RuntimeException;
use Vanadi\Account\Models\Company;

final class CredentialsResolver
{
    public function forCompany(Company $company): OscuCredentials
    {
        $tin = $company->kra_pin ?? throw new RuntimeException('Company KRA PIN is required for eTIMS.');
        $cmc = $company->etims_cmc_key ?: (string) config('vanadi-etims.cmc_key', '');

        return new OscuCredentials(
            tin: $tin,
            bhfId: $company->etims_branch_id ?: '00',
            cmcKey: $cmc,
            sdcId: $company->etims_sdc_id,
            deviceSerial: $company->etims_device_serial,
        );
    }
}
