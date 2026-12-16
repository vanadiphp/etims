<?php

declare(strict_types=1);

namespace Vanadi\Etims\Commands;

use Illuminate\Console\Command;
use Vanadi\Account\Models\Company;
use Vanadi\Etims\Services\ItemSyncService;

class SyncItemClassificationsCommand extends Command
{
    protected $signature = 'vanadi-etims:sync-classifications
                            {company : Company ID}
                            {--last-req=20160101000000 : OSCU lastReqDt}';

    protected $description = 'Cache KRA item classification codes for a company';

    public function handle(ItemSyncService $sync): int
    {
        $company = Company::query()->findOrFail((int) $this->argument('company'));
        $result = $sync->syncClassifications($company, (string) $this->option('last-req'));

        if (isset($result['error'])) {
            $this->error($result['error']);

            return self::FAILURE;
        }

        $this->info("Synced {$result['synced']} classification(s).");

        return self::SUCCESS;
    }
}
