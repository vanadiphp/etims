<?php

declare(strict_types=1);

namespace Vanadi\Etims\Services;

use Vanadi\Account\Models\Company;
use Vanadi\Etims\Clients\EtimsClient;
use Vanadi\Etims\Models\EtimsCodeList;
use Vanadi\Etims\Support\CredentialsResolver;
use Vanadi\Etims\Support\MissingEtimsCredentialsException;

final class CodeListSyncService
{
    public function __construct(
        private readonly EtimsClient $client,
        private readonly CredentialsResolver $credentials,
    ) {}

    /**
     * @return array{synced: int, error?: string}
     */
    public function sync(Company $company, string $lastReqDt = '20160101000000'): array
    {
        try {
            $creds = $this->credentials->forCompany($company);
        } catch (MissingEtimsCredentialsException $e) {
            return ['synced' => 0, 'error' => $e->getMessage()];
        }

        $result = $this->client->selectCodeList($creds, $lastReqDt);
        if (! ($result['successful'] ?? false)) {
            return ['synced' => 0, 'error' => $result['error'] ?? 'Code list sync failed'];
        }

        $count = 0;
        foreach ($result['classes'] as $cls) {
            $cdCls = (string) ($cls['cdCls'] ?? '');
            foreach ($cls['dtlList'] ?? [] as $row) {
                $cd = (string) ($row['cd'] ?? '');
                if ($cdCls === '' || $cd === '') {
                    continue;
                }
                EtimsCodeList::query()->updateOrCreate(
                    [
                        'company_id' => $company->id,
                        'cd_cls' => $cdCls,
                        'cd' => $cd,
                    ],
                    [
                        'cd_nm' => $row['cdNm'] ?? null,
                        'cd_desc' => $row['cdDesc'] ?? null,
                        'srt_ord' => isset($row['srtOrd']) ? (int) $row['srtOrd'] : null,
                        'use_yn' => ($row['useYn'] ?? 'Y') === 'Y',
                    ],
                );
                $count++;
            }
        }

        return ['synced' => $count];
    }

    /**
     * @return array<string, string> code => name
     */
    public function options(Company $company, string $cdCls): array
    {
        return EtimsCodeList::query()
            ->where('company_id', $company->id)
            ->where('cd_cls', $cdCls)
            ->where('use_yn', true)
            ->orderBy('srt_ord')
            ->pluck('cd_nm', 'cd')
            ->map(fn ($nm, $cd) => $nm ?: (string) $cd)
            ->all();
    }
}
