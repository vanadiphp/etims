<?php

declare(strict_types=1);

namespace Vanadi\Etims\Services;

use Vanadi\Account\Models\Partner;
use Vanadi\Etims\Clients\EtimsClient;
use Vanadi\Etims\Support\CredentialsResolver;

final class BranchCustomerService
{
    public function __construct(
        private readonly EtimsClient $client,
        private readonly CredentialsResolver $credentials,
    ) {}

    /**
     * @return array{successful: bool, error?: string, raw?: array<string, mixed>}
     */
    public function sync(Partner $partner): array
    {
        $partner->loadMissing('company');
        $pin = $partner->kra_pin;
        if (blank($pin)) {
            return ['successful' => false, 'error' => 'Partner KRA PIN is required.'];
        }

        $creds = $this->credentials->forCompany($partner->company);

        return $this->client->saveBranchCustomer([
            'custTin' => $pin,
            'custNm' => $partner->name,
            'adrs' => null,
            'telNo' => null,
            'email' => $partner->email,
            'faxNo' => null,
            'useYn' => 'Y',
            'remark' => null,
            'regrId' => 'vanadi',
            'regrNm' => 'vanadi',
            'modrId' => 'vanadi',
            'modrNm' => 'vanadi',
        ], $creds);
    }
}
