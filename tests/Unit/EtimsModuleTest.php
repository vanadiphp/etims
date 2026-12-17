<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Vanadi\Etims\EtimsPlugin;
use Vanadi\Etims\Vanadi\EtimsModule;
use Vanadi\Filament\Events\RegisterVanadiModules;
use Vanadi\Filament\Support\ModuleRegistry;

it('describes the etims module for vanadiphp/filament', function (): void {
    $module = new EtimsModule;

    expect($module->id())->toBe('etims')
        ->and($module->label())->toBe('Kenya eTIMS')
        ->and($module->dependsOn())->toBe(['account', 'l10n-ke'])
        ->and($module->panels())->toBe([])
        ->and($module->pluginsFor('accounting'))->toHaveCount(1)
        ->and($module->pluginsFor('accounting')[0])->toBeInstanceOf(EtimsPlugin::class)
        ->and($module->pluginsFor('admin'))->toBe([])
        ->and($module->resources())->not->toBeEmpty();
});

it('registers EtimsModule when RegisterVanadiModules is dispatched', function (): void {
    $registry = new ModuleRegistry;

    Event::dispatch(new RegisterVanadiModules($registry));

    expect($registry->has('etims'))->toBeTrue()
        ->and($registry->modules['etims'])->toBeInstanceOf(EtimsModule::class);
});
