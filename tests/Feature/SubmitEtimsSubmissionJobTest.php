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
use Vanadi\Etims\Jobs\SubmitEtimsSubmissionJob;
use Vanadi\Etims\Models\EtimsSubmission;
use Vanadi\Etims\Services\FiscalizeMove;

it('submits an existing outbox row via FiscalizeMove', function (): void {
    $company = Company::query()->create(['name' => 'Job Co', 'currency' => 'KES']);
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

    $submission = EtimsSubmission::query()->create([
        'company_id' => $company->id,
        'move_id' => $invoice->id,
        'status' => SubmissionStatus::Pending,
        'attempts' => 0,
    ]);

    (new SubmitEtimsSubmissionJob($submission->id))->handle(app(FiscalizeMove::class));

    expect($submission->fresh()->status)->toBe(SubmissionStatus::Signed);
});

it('no-ops when the submission id does not exist', function (): void {
    $before = EtimsSubmission::query()->count();

    (new SubmitEtimsSubmissionJob(999_999))->handle(app(FiscalizeMove::class));

    expect(EtimsSubmission::query()->count())->toBe($before);
});
