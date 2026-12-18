<?php

declare(strict_types=1);

namespace Vanadi\Etims\Services;

use Vanadi\Account\Models\Company;
use Vanadi\Etims\Clients\EtimsClient;
use Vanadi\Etims\Support\DeviceInitResult;
use Vanadi\Etims\Support\MissingEtimsCredentialsException;

final class DeviceInitService
{
    public function __construct(
        private readonly EtimsClient $client,
    ) {}

    public function initialize(Company $company, ?string $deviceSerial = null): DeviceInitResult
    {
        if (blank($company->kra_pin)) {
            return DeviceInitResult::fail(MissingEtimsCredentialsException::kraPin()->getMessage());
        }

        $tin = (string) $company->kra_pin;
        $bhfId = $company->etims_branch_id ?: '00';
        $serial = $deviceSerial ?: $company->etims_device_serial;

        if (blank($serial)) {
            return DeviceInitResult::fail(MissingEtimsCredentialsException::deviceSerial()->getMessage());
        }

        $result = $this->client->initializeDevice($tin, $bhfId, (string) $serial);

        if ($result->successful) {
            $company->forceFill([
                'etims_device_serial' => $serial,
                'etims_cmc_key' => $result->cmcKey,
                'etims_sdc_id' => $result->sdcId,
            ])->save();
        }

        return $result;
    }
}
