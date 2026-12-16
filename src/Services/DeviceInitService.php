<?php

declare(strict_types=1);

namespace Vanadi\Etims\Services;

use RuntimeException;
use Vanadi\Account\Models\Company;
use Vanadi\Etims\Clients\EtimsClient;
use Vanadi\Etims\Support\DeviceInitResult;

final class DeviceInitService
{
    public function __construct(
        private readonly EtimsClient $client,
    ) {}

    public function initialize(Company $company, ?string $deviceSerial = null): DeviceInitResult
    {
        $tin = $company->kra_pin ?? throw new RuntimeException('Company KRA PIN is required.');
        $bhfId = $company->etims_branch_id ?: '00';
        $serial = $deviceSerial
            ?: $company->etims_device_serial
            ?: throw new RuntimeException('Device serial (dvcSrlNo) is required for OSCU init.');

        $result = $this->client->initializeDevice($tin, $bhfId, $serial);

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
