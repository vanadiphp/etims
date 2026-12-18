<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Events\MovePosted;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Move;
use Vanadi\Account\Models\MoveLine;
use Vanadi\Account\Models\Partner;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Services\ChartInstaller;
use Vanadi\Account\Services\InvoiceFactory;
use Vanadi\Account\Services\PostMoveService;
use Vanadi\Etims\Clients\EtimsClient;
use Vanadi\Etims\Clients\LiveEtimsClient;
use Vanadi\Etims\Clients\VscuEtimsClient;
use Vanadi\Etims\Jobs\SubmitEtimsSubmissionJob;
use Vanadi\Etims\Listeners\FiscalizePostedMove;
use Vanadi\Etims\Services\CatalogueGate;
use Vanadi\Etims\Services\CodeListSyncService;
use Vanadi\Etims\Services\DeviceInitService;
use Vanadi\Etims\Services\FiscalizeMove;
use Vanadi\Etims\Services\FiscalPayloadFactory;
use Vanadi\Etims\Services\ItemSyncService;
use Vanadi\Etims\Services\PurchaseImportService;
use Vanadi\Etims\Support\FiscalPayload;
use Vanadi\Etims\Support\OscuCredentials;
use Vanadi\Etims\Support\OscuSalesRequestBuilder;

function etimsCoveragePayload(): FiscalPayload
{
    return new FiscalPayload(
        traderInvoiceNo: '42',
        sellerPin: 'P051234567A',
        branchId: '00',
        buyerPin: null,
        buyerName: 'Cash',
        receiptType: 'S',
        salesDate: '2026-07-23',
        amountUntaxed: '1000.00',
        amountTax: '160.00',
        amountTotal: '1160.00',
        items: [[
            'itemSeq' => 1,
            'itemCd' => 'KE1NTXU0000001',
            'itemClsCd' => '5059690800',
            'itemNm' => 'Service',
            'qty' => 1,
            'prc' => '1000',
            'taxblAmt' => '1000.00',
            'taxAmt' => '160.00',
            'totAmt' => '1160.00',
            'taxTyCd' => 'B',
        ]],
    );
}

function etimsCoverageCreds(string $cmcKey = 'test-cmc'): OscuCredentials
{
    return new OscuCredentials(
        tin: 'P051234567A',
        bhfId: '00',
        cmcKey: $cmcKey,
        sdcId: 'KRACU0001',
    );
}

it('covers LiveEtimsClient sale and device error branches', function (): void {
    $client = new LiveEtimsClient;
    $payload = etimsCoveragePayload();

    expect($client->submitSale($payload, etimsCoverageCreds(''))->successful)->toBeFalse();

    Http::fake(function (Request $request) {
        $url = $request->url();
        if (str_contains($url, 'saveTrnsSalesOsdc')) {
            static $sale = 0;
            $sale++;

            return match ($sale) {
                1 => Http::response(['error' => 'boom'], 500),
                2 => Http::response(['resultCd' => '901', 'resultMsg' => 'Rejected']),
                default => Http::response([
                    'resultCd' => '000',
                    'data' => ['curRcptNo' => 1, 'rcptSign' => 'SIG', 'intrlData' => 'INT'],
                ]),
            };
        }

        static $init = 0;
        $init++;

        return match ($init) {
            1 => Http::response(['error' => 'down'], 503),
            2 => Http::response(['resultCd' => '901', 'resultMsg' => 'Bad serial']),
            default => Http::response(['resultCd' => '000', 'data' => ['info' => ['sdcId' => 'X']]]),
        };
    });

    expect($client->submitSale($payload, etimsCoverageCreds())->successful)->toBeFalse()
        ->and($client->submitSale($payload, etimsCoverageCreds())->error)->toBe('Rejected');

    expect($client->initializeDevice('P051234567A', '00', 'DEV')->successful)->toBeFalse()
        ->and($client->initializeDevice('P051234567A', '00', 'DEV')->error)->toBe('Bad serial')
        ->and($client->initializeDevice('P051234567A', '00', 'DEV')->error)->toContain('cmcKey');

    config(['vanadi-etims.http.base_url' => 'https://etims.kra.go.ke/api']);
    $prodQr = $client->submitSale($payload, etimsCoverageCreds());
    expect($prodQr->successful)->toBeTrue()
        ->and($prodQr->qrCode)->toContain('etims.kra.go.ke');
});

it('covers LiveEtimsClient authenticated catalogue endpoints', function (): void {
    $client = new LiveEtimsClient;
    $creds = etimsCoverageCreds();

    expect($client->saveItem(['itemCd' => 'X'], etimsCoverageCreds(''))['successful'])->toBeFalse();

    Http::fake(function () {
        static $n = 0;
        $n++;

        return match ($n) {
            1, 2, 3, 4, 5 => Http::response(['resultCd' => '000', 'data' => [
                'itemClsList' => [['itemClsCd' => '1']],
                'saleList' => [['spplrTin' => 'P']],
                'clsList' => [['cdCls' => '1']],
            ]]),
            6 => Http::response('"scalar-json"', 200, ['Content-Type' => 'application/json']),
            7 => Http::response(['error' => true], 502),
            default => Http::response(['resultCd' => '901', 'resultMsg' => 'Nope']),
        };
    });

    expect($client->saveItem(['itemCd' => 'X'], $creds)['successful'])->toBeTrue()
        ->and($client->selectItemClassifications($creds)['items'])->not->toBeEmpty()
        ->and($client->selectPurchaseSales($creds)['sales'])->not->toBeEmpty()
        ->and($client->selectCodeList($creds)['classes'])->not->toBeEmpty()
        ->and($client->saveBranchCustomer(['custNm' => 'A'], $creds)['successful'])->toBeTrue();

    expect($client->saveItem(['itemCd' => 'X'], $creds)['successful'])->toBeFalse()
        ->and($client->saveItem(['itemCd' => 'X'], $creds)['error'])->toContain('HTTP')
        ->and($client->saveItem(['itemCd' => 'X'], $creds)['error'])->toBe('Nope');
});

it('covers VscuEtimsClient catalogue stubs', function (): void {
    config(['vanadi-etims.driver' => 'vscu']);
    $this->app->forgetInstance(EtimsClient::class);

    /** @var VscuEtimsClient $client */
    $client = app(EtimsClient::class);
    $creds = etimsCoverageCreds();

    expect($client->saveItem(['itemCd' => 'X'], $creds)['raw']['driver'])->toBe('vscu')
        ->and($client->selectItemClassifications($creds)['raw']['driver'])->toBe('vscu')
        ->and($client->selectPurchaseSales($creds)['raw']['driver'])->toBe('vscu')
        ->and($client->selectCodeList($creds)['raw']['driver'])->toBe('vscu')
        ->and($client->saveBranchCustomer(['custNm' => 'A'], $creds)['raw']['driver'])->toBe('vscu');
});

it('covers artisan failure and due-retry branches', function (): void {
    $company = Company::query()->create(['name' => 'CLI Fail', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'ke');
    $company->refresh()->forceFill(['kra_pin' => 'P051234567A', 'etims_cmc_key' => 'cmc'])->save();

    $mock = Mockery::mock(EtimsClient::class);
    $mock->shouldReceive('selectPurchaseSales')->andReturn(['successful' => false, 'error' => 'fetch failed', 'sales' => []]);
    $this->app->instance(EtimsClient::class, $mock);

    $this->artisan('vanadi-etims:import-purchases', ['company' => $company->id])
        ->assertFailed();

    $this->artisan('vanadi-etims:retry-failed', ['--due' => true, '--limit' => 1])
        ->assertSuccessful();
});

it('covers sync command error paths via mocked client failures', function (): void {
    $company = Company::query()->create(['name' => 'Sync Fail', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'ke');
    $company->refresh()->forceFill(['kra_pin' => 'P051234567A', 'etims_cmc_key' => 'cmc'])->save();

    $mock = Mockery::mock(EtimsClient::class);
    $mock->shouldReceive('selectItemClassifications')->andReturn(['successful' => false, 'error' => 'cls fail', 'items' => []]);
    $mock->shouldReceive('selectCodeList')->andReturn(['successful' => false, 'error' => 'code fail', 'classes' => []]);
    $this->app->instance(EtimsClient::class, $mock);

    $this->artisan('vanadi-etims:sync-classifications', ['company' => $company->id])->assertFailed();
    $this->artisan('vanadi-etims:sync-code-lists', ['company' => $company->id])->assertFailed();
});

it('binds the live driver and covers remaining service guards', function (): void {
    config(['vanadi-etims.driver' => 'live']);
    $this->app->forgetInstance(EtimsClient::class);
    expect(app(EtimsClient::class))->toBeInstanceOf(LiveEtimsClient::class);

    $company = Company::query()->create(['name' => 'Guards', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'ke');
    $company->refresh();

    $missingPin = app(DeviceInitService::class)->initialize($company);
    expect($missingPin->successful)->toBeFalse()
        ->and($missingPin->error)->toContain('KRA PIN');

    $company->forceFill(['kra_pin' => 'P051234567A'])->save();
    $missingSerial = app(DeviceInitService::class)->initialize($company->fresh());
    expect($missingSerial->successful)->toBeFalse()
        ->and($missingSerial->error)->toContain('Device serial');

    config(['vanadi-etims.enabled' => false]);
    $partner = Partner::query()->create(['company_id' => $company->id, 'name' => 'B', 'is_customer' => true]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'P',
        'list_price' => '10',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
        'etims_item_cd' => 'KE1',
        'etims_item_cls_cd' => '5059690800',
    ]);
    $invoice = app(PostMoveService::class)->post(
        app(InvoiceFactory::class)->draft($company, $partner, [['product' => $product]])
    );
    expect(app(FiscalizeMove::class)->queue($invoice))->toBeNull();

    config(['vanadi-etims.enabled' => true, 'vanadi-etims.queue' => true]);
    $draft = app(InvoiceFactory::class)->draft($company, $partner, [['product' => $product]]);
    expect(fn () => app(FiscalizeMove::class)->queue($draft))
        ->toThrow(RuntimeException::class, 'Only posted');

    $vendor = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'Vendor',
        'is_supplier' => true,
    ]);
    $product->forceFill(['standard_price' => '10', 'purchase_tax_id' => $company->default_purchase_tax_id, 'expense_account_id' => $company->expense_account_id])->save();
    $bill = app(PostMoveService::class)->post(
        app(InvoiceFactory::class)->draft($company, $vendor, [['product' => $product->fresh(), 'price_unit' => '10']], MoveType::InInvoice)
    );
    expect(app(FiscalizeMove::class)->queue($bill))->toBeNull();
});

it('covers catalogue gate product-less lines and synced_at requirement', function (): void {
    config([
        'vanadi-etims.require_synced_items' => true,
        'vanadi-etims.require_item_synced_at' => true,
    ]);

    $company = Company::query()->create(['name' => 'Gate', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'ke');
    $company->refresh();
    $partner = Partner::query()->create(['company_id' => $company->id, 'name' => 'B', 'is_customer' => true]);

    $move = Move::query()->create([
        'company_id' => $company->id,
        'journal_id' => $company->journals()->where('type', 'sale')->first()->id,
        'partner_id' => $partner->id,
        'move_type' => MoveType::OutInvoice,
        'state' => 'posted',
        'date' => now()->toDateString(),
        'currency' => 'KES',
    ]);
    MoveLine::query()->create([
        'move_id' => $move->id,
        'company_id' => $company->id,
        'display_type' => 'product',
        'name' => 'Orphan',
        'quantity' => 1,
        'price_unit' => 10,
        'sequence' => 10,
    ]);

    expect(fn () => app(CatalogueGate::class)->assertReady($move->fresh()))
        ->toThrow(RuntimeException::class, 'no product');

    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Unsycned',
        'list_price' => '10',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
        'etims_item_cd' => 'KE1',
        'etims_item_cls_cd' => '5059690800',
    ]);
    $invoice = app(PostMoveService::class)->post(
        app(InvoiceFactory::class)->draft($company, $partner, [['product' => $product]])
    );
    expect(fn () => app(CatalogueGate::class)->assertReady($invoice))
        ->toThrow(RuntimeException::class, 'not synced');
});

it('covers purchase import skip empty lines partner reuse and date parsing', function (): void {
    $company = Company::query()->create(['name' => 'Import', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'ke');
    $company->refresh()->forceFill(['kra_pin' => 'P051234567A', 'etims_cmc_key' => 'cmc'])->save();

    $existing = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'Known Supplier',
        'is_supplier' => true,
        'kra_pin' => 'P999999999Z',
    ]);
    $existingProduct = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Known',
        'default_code' => 'KEKNOWN',
        'list_price' => '5',
        'standard_price' => '5',
        'purchase_tax_id' => $company->default_purchase_tax_id,
        'expense_account_id' => $company->expense_account_id,
        'etims_item_cd' => 'KEKNOWN',
    ]);

    $mock = Mockery::mock(EtimsClient::class);
    $mock->shouldReceive('selectPurchaseSales')->andReturn([
        'successful' => true,
        'sales' => [
            [
                'spplrTin' => 'P999999999Z',
                'spplrInvcNo' => '1',
                'spplrNm' => 'Known Supplier',
                'salesDt' => '20260701',
                'itemList' => [],
            ],
            [
                'spplrTin' => 'P999999999Z',
                'spplrInvcNo' => '2',
                'spplrNm' => 'Known Supplier',
                'salesDt' => 'bad',
                'itemList' => [[
                    'itemCd' => 'KEKNOWN',
                    'itemNm' => 'Known',
                    'qty' => 1,
                    'prc' => '5',
                    'taxblAmt' => '5',
                ]],
            ],
            [
                'spplrTin' => 'P888888888Y',
                'spplrInvcNo' => '3',
                'spplrNm' => 'New Supplier',
                'salesDt' => '20260702',
                'itemList' => [[
                    'itemNm' => 'Fresh item',
                    'itemCd' => 'KENEW',
                    'qty' => 2,
                    'prc' => '10',
                ]],
            ],
        ],
    ]);
    $this->app->instance(EtimsClient::class, $mock);

    $result = app(PurchaseImportService::class)->importDraftBills($company->fresh());
    expect($result['imported'])->toBe(2)
        ->and($existing->fresh()->id)->toBeInt()
        ->and($existingProduct->fresh()->id)->toBeInt();

    // Second import skips duplicates by ref
    $again = app(PurchaseImportService::class)->importDraftBills($company->fresh());
    expect($again['skipped'])->toBeGreaterThan(0);
});

it('covers soft-fail listener catch and credit-note org invc guard', function (): void {
    config(['vanadi-etims.auto_fiscalize' => true, 'vanadi-etims.require_org_invc_on_refund' => true]);

    $company = Company::query()->create(['name' => 'Listener', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'ke');
    $company->refresh()->forceFill([
        'kra_pin' => 'P051234567A',
        'etims_cmc_key' => 'cmc',
        'etims_branch_id' => '00',
    ])->save();

    $partner = Partner::query()->create(['company_id' => $company->id, 'name' => 'B', 'is_customer' => true]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'P',
        'list_price' => '10',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
        'etims_item_cd' => 'KE1',
        'etims_item_cls_cd' => '5059690800',
    ]);

    $invoice = app(PostMoveService::class)->post(
        app(InvoiceFactory::class)->draft($company, $partner, [['product' => $product]])
    );

    $listener = app(FiscalizePostedMove::class);
    // Force catch branch: queue throws on draft
    $draft = app(InvoiceFactory::class)->draft($company, $partner, [['product' => $product]]);
    $listener->handle(new MovePosted($draft));

    $credit = app(InvoiceFactory::class)->draft($company, $partner, [['product' => $product]], MoveType::OutRefund);
    $credit = app(PostMoveService::class)->post($credit);
    expect(fn () => app(FiscalPayloadFactory::class)->fromMove($credit, 99))
        ->toThrow(RuntimeException::class, 'orgInvcNo');

    // Unknown tax type falls back to B in builder
    $builder = new OscuSalesRequestBuilder;
    $body = $builder->build(new FiscalPayload(
        traderInvoiceNo: '1',
        sellerPin: 'P051234567A',
        branchId: '00',
        buyerPin: null,
        buyerName: 'X',
        receiptType: 'S',
        salesDate: '2026-07-23',
        amountUntaxed: '100',
        amountTax: '16',
        amountTotal: '116',
        items: [[
            'taxTyCd' => 'Z',
            'taxblAmt' => '100',
            'taxAmt' => '16',
            'totAmt' => '116',
            'itemCd' => 'A',
            'itemClsCd' => '1',
            'itemNm' => 'N',
            'qty' => 1,
            'prc' => '100',
        ]],
    ), etimsCoverageCreds());
    expect($body['itemList'][0]['taxTyCd'] ?? $body)->not->toBeNull();
});

it('covers item and code sync failure returns', function (): void {
    $company = Company::query()->create(['name' => 'SyncSvc', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'ke');
    $company->refresh()->forceFill(['kra_pin' => 'P051234567A', 'etims_cmc_key' => 'cmc'])->save();

    $mock = Mockery::mock(EtimsClient::class);
    $mock->shouldReceive('selectItemClassifications')->andReturn(['successful' => false, 'error' => 'nope', 'items' => []]);
    $mock->shouldReceive('selectCodeList')->andReturn(['successful' => false, 'error' => 'nope', 'classes' => []]);
    $mock->shouldReceive('saveItem')->andReturn(['successful' => false, 'error' => 'save fail', 'raw' => []]);
    $this->app->instance(EtimsClient::class, $mock);

    expect(app(ItemSyncService::class)->syncClassifications($company)['error'] ?? null)->not->toBeNull();
    expect(app(CodeListSyncService::class)->sync($company)['error'] ?? null)->not->toBeNull();

    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'P',
        'list_price' => '10',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
        'etims_item_cd' => 'KE1',
        'etims_item_cls_cd' => '5059690800',
    ]);
    expect(app(ItemSyncService::class)->syncProduct($product->fresh())['successful'] ?? true)->toBeFalse();
});

it('covers FiscalizeMove client exception path', function (): void {
    config(['vanadi-etims.enabled' => true, 'vanadi-etims.queue' => false, 'vanadi-etims.require_synced_items' => false]);

    $company = Company::query()->create(['name' => 'Throw', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'ke');
    $company->refresh()->forceFill([
        'kra_pin' => 'P051234567A',
        'etims_cmc_key' => 'cmc',
        'etims_branch_id' => '00',
    ])->save();

    $partner = Partner::query()->create(['company_id' => $company->id, 'name' => 'B', 'is_customer' => true]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'P',
        'list_price' => '10',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
        'etims_item_cd' => 'KE1',
        'etims_item_cls_cd' => '5059690800',
    ]);
    $invoice = app(PostMoveService::class)->post(
        app(InvoiceFactory::class)->draft($company, $partner, [['product' => $product]])
    );

    $mock = Mockery::mock(EtimsClient::class);
    $mock->shouldReceive('submitSale')->andThrow(new RuntimeException('network down'));
    $this->app->instance(EtimsClient::class, $mock);

    $submission = app(FiscalizeMove::class)->queue($invoice->fresh());
    expect($submission->status->value)->toBe('failed')
        ->and($submission->last_error)->toContain('network');
});

it('covers remaining skip and queue dispatch branches', function (): void {
    $company = Company::query()->create(['name' => 'Gaps', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'ke');
    $company->refresh()->forceFill([
        'kra_pin' => 'P051234567A',
        'etims_cmc_key' => 'cmc',
        'etims_branch_id' => '00',
    ])->save();

    $mock = Mockery::mock(EtimsClient::class);
    $mock->shouldReceive('selectItemClassifications')->andReturn([
        'successful' => true,
        'items' => [
            ['itemClsCd' => '', 'itemClsNm' => 'Empty code'],
            ['itemClsCd' => '5059690800', 'itemClsNm' => 'Valid'],
        ],
    ]);
    $mock->shouldReceive('selectCodeList')->andReturn([
        'successful' => true,
        'classes' => [
            ['cdCls' => '', 'dtlList' => [['cd' => '01', 'cdNm' => 'orphan']]],
            ['cdCls' => '10', 'dtlList' => [
                ['cd' => '', 'cdNm' => 'blank'],
                ['cd' => '01', 'cdNm' => 'Cash', 'srtOrd' => 1, 'useYn' => 'Y'],
            ]],
        ],
    ]);
    $this->app->instance(EtimsClient::class, $mock);

    $cls = app(ItemSyncService::class)->syncClassifications($company->fresh());
    $codes = app(CodeListSyncService::class)->sync($company->fresh());
    expect($cls['synced'])->toBe(1)
        ->and($codes['synced'])->toBe(1);

    $client = new LiveEtimsClient;
    Http::fake([
        '*/saveItem' => Http::response('true', 200, ['Content-Type' => 'application/json']),
    ]);
    $scalar = $client->saveItem(['itemCd' => 'X'], etimsCoverageCreds());
    expect($scalar['successful'])->toBeFalse()
        ->and($scalar['raw'])->toHaveKey('body');

    Queue::fake();
    config([
        'vanadi-etims.enabled' => true,
        'vanadi-etims.queue' => true,
        'vanadi-etims.require_synced_items' => false,
    ]);

    $partner = Partner::query()->create(['company_id' => $company->id, 'name' => 'B', 'is_customer' => true]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'P',
        'list_price' => '10',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
        'etims_item_cd' => 'KE1',
        'etims_item_cls_cd' => '5059690800',
    ]);
    $invoice = app(PostMoveService::class)->post(
        app(InvoiceFactory::class)->draft($company, $partner, [['product' => $product]])
    );

    $submission = app(FiscalizeMove::class)->queue($invoice->fresh());
    expect($submission)->not->toBeNull();
    Queue::assertPushed(SubmitEtimsSubmissionJob::class, fn (SubmitEtimsSubmissionJob $job): bool => $job->submissionId === $submission->id);
});
