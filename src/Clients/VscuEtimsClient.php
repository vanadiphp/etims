<?php

declare(strict_types=1);

namespace Vanadi\Etims\Clients;

use Vanadi\Etims\Contracts\LocalSigner;
use Vanadi\Etims\Support\DeviceInitResult;
use Vanadi\Etims\Support\FiscalPayload;
use Vanadi\Etims\Support\FiscalResult;
use Vanadi\Etims\Support\OscuCredentials;

/**
 * VSCU driver stub: signs sales locally; catalogue/sync endpoints stay mock-shaped.
 *
 * Real VSCU still needs a certified local SCU + eventual KRA sync path. This client
 * only proves the driver seam so hosts can select `VANADI_ETIMS_DRIVER=vscu`.
 */
final class VscuEtimsClient implements EtimsClient
{
    public function __construct(
        private readonly LocalSigner $signer,
        private readonly MockEtimsClient $catalogue = new MockEtimsClient,
    ) {}

    public function submitSale(FiscalPayload $payload, OscuCredentials $credentials): FiscalResult
    {
        return $this->signer->signSale($payload, $credentials);
    }

    public function initializeDevice(string $tin, string $bhfId, string $deviceSerial): DeviceInitResult
    {
        // Stub "local keystore" material — not issued by KRA selectInitOsdcInfo.
        return DeviceInitResult::ok(
            cmcKey: 'vscu-local-'.substr(hash('sha256', $tin.$bhfId.$deviceSerial), 0, 24),
            sdcId: 'VSCUSTUB001',
            mrcNo: 'VSCUMRC001',
            tradeName: 'VSCU Stub Trader',
            branchName: 'HQ',
            raw: [
                'driver' => 'vscu',
                'signer' => 'stub',
                'dvcSrlNo' => $deviceSerial,
                'warning' => 'Local stub init — replace with certified VSCU key provisioning.',
            ],
        );
    }

    public function saveItem(array $item, OscuCredentials $credentials): array
    {
        $result = $this->catalogue->saveItem($item, $credentials);
        $result['raw']['driver'] = 'vscu';
        $result['raw']['note'] = 'Catalogue stubbed; production VSCU may still call OSCU saveItem.';

        return $result;
    }

    public function selectItemClassifications(OscuCredentials $credentials, string $lastReqDt = '20160101000000'): array
    {
        $result = $this->catalogue->selectItemClassifications($credentials, $lastReqDt);
        $result['raw']['driver'] = 'vscu';

        return $result;
    }

    public function selectPurchaseSales(OscuCredentials $credentials, string $lastReqDt = '20160101000000'): array
    {
        $result = $this->catalogue->selectPurchaseSales($credentials, $lastReqDt);
        $result['raw']['driver'] = 'vscu';

        return $result;
    }

    public function selectCodeList(OscuCredentials $credentials, string $lastReqDt = '20160101000000'): array
    {
        $result = $this->catalogue->selectCodeList($credentials, $lastReqDt);
        $result['raw']['driver'] = 'vscu';

        return $result;
    }

    public function saveBranchCustomer(array $customer, OscuCredentials $credentials): array
    {
        $result = $this->catalogue->saveBranchCustomer($customer, $credentials);
        $result['raw']['driver'] = 'vscu';

        return $result;
    }
}
