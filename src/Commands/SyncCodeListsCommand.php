<?php

declare(strict_types=1);

namespace Vanadi\Etims\Commands;

use Illuminate\Console\Command;
use Vanadi\Account\Models\Company;
use Vanadi\Etims\Services\CodeListSyncService;

class SyncCodeListsCommand extends Command
{
    protected $signature = 'vanadi-etims:sync-code-lists
                            {company : Company ID}
                            {--last-req=20160101000000 : OSCU lastReqDt}';

    protected $description = 'Cache KRA OSCU code lists (tax, payment, credit reasons)';

    public function handle(CodeListSyncService $sync): int
    {
        $company = Company::query()->findOrFail((int) $this->argument('company'));
        $result = $sync->sync($company, (string) $this->option('last-req'));
        if (isset($result['error'])) {
            $this->error($result['error']);

            return self::FAILURE;
        }
        $this->info("Synced {$result['synced']} code(s).");

        return self::SUCCESS;
    }
}
