<?php

declare(strict_types=1);

use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Move;
use Vanadi\Account\Models\Partner;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Services\ChartInstaller;
use Vanadi\Account\Services\InvoiceFactory;
use Vanadi\Account\Services\PostMoveService;
use Vanadi\Etims\Enums\SubmissionStatus;
use Vanadi\Etims\Models\EtimsSubmission;

it('runs vanadi-etims:sync-classifications successfully', function (): void {
    $company = Company::query()->create(['name' => 'CLI', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'ke');
    $company->refresh()->forceFill(['kra_pin' => 'P051234567A', 'etims_cmc_key' => 'cmc'])->save();

    $this->artisan('vanadi-etims:sync-classifications', ['company' => $company->id])
        ->assertSuccessful();
});

it('runs vanadi-etims:sync-code-lists successfully', function (): void {
    $company = Company::query()->create(['name' => 'CLI', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'ke');
    $company->refresh()->forceFill(['kra_pin' => 'P051234567A', 'etims_cmc_key' => 'cmc'])->save();

    $this->artisan('vanadi-etims:sync-code-lists', ['company' => $company->id])
        ->assertSuccessful();
});

it('runs vanadi-etims:import-purchases successfully', function (): void {
    $company = Company::query()->create(['name' => 'CLI', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'ke');
    $company->refresh()->forceFill(['kra_pin' => 'P051234567A', 'etims_cmc_key' => 'cmc'])->save();

    $this->artisan('vanadi-etims:import-purchases', ['company' => $company->id])
        ->assertSuccessful();
});

it('runs vanadi-etims:retry-failed on failed submissions', function (): void {
    $company = Company::query()->create(['name' => 'Retry', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'ke');
    $company->refresh()->forceFill(['kra_pin' => 'P051234567A', 'etims_cmc_key' => 'cmc'])->save();

    $partner = Partner::query()->create(['company_id' => $company->id, 'name' => 'B', 'is_customer' => true]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'S',
        'list_price' => '10',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
        'etims_item_cd' => 'KE1',
        'etims_item_cls_cd' => '5059690800',
    ]);

    /** @var Move $invoice */
    $invoice = app(PostMoveService::class)->post(
        app(InvoiceFactory::class)->draft($company, $partner, [['product' => $product]])
    );

    EtimsSubmission::query()->create([
        'company_id' => $company->id,
        'move_id' => $invoice->id,
        'status' => SubmissionStatus::Failed,
        'attempts' => 1,
        'last_error' => 'previous failure',
    ]);

    $this->artisan('vanadi-etims:retry-failed', ['--limit' => 5])
        ->assertSuccessful();
});
