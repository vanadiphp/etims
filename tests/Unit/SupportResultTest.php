<?php

declare(strict_types=1);

use Vanadi\Etims\Support\DeviceInitResult;
use Vanadi\Etims\Support\FiscalResult;

it('builds a failed fiscal result with error and raw payload', function (): void {
    $result = FiscalResult::fail('OSCU rejected', ['code' => '999']);

    expect($result->successful)->toBeFalse()
        ->and($result->error)->toBe('OSCU rejected')
        ->and($result->cuInvoiceNo)->toBeNull()
        ->and($result->raw)->toBe(['code' => '999']);
});

it('builds a failed device init result', function (): void {
    $result = DeviceInitResult::fail('Invalid serial', ['resultCd' => '902']);

    expect($result->successful)->toBeFalse()
        ->and($result->error)->toBe('Invalid serial')
        ->and($result->cmcKey)->toBeNull()
        ->and($result->raw['resultCd'])->toBe('902');
});
