<?php

declare(strict_types=1);

namespace Vanadi\Etims\Commands;

use Illuminate\Console\Command;
use Vanadi\Account\Models\Company;
use Vanadi\Etims\Services\PurchaseImportService;

class ImportPurchasesCommand extends Command
{
    protected $signature = 'vanadi-etims:import-purchases
                            {company : Company ID}
                            {--last-req=20160101000000 : OSCU lastReqDt}';

    protected $description = 'Fetch supplier invoices from OSCU and draft vendor bills';

    public function handle(PurchaseImportService $importer): int
    {
        $company = Company::query()->findOrFail((int) $this->argument('company'));
        $result = $importer->importDraftBills($company, (string) $this->option('last-req'));

        if (isset($result['error'])) {
            $this->error($result['error']);

            return self::FAILURE;
        }

        $this->info("Imported {$result['imported']} draft bill(s): ".implode(', ', $result['drafts']));

        return self::SUCCESS;
    }
}
