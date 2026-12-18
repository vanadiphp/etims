<?php

declare(strict_types=1);

use Filament\Panel;
use Vanadi\Etims\EtimsPlugin;

it('exposes a stable filament plugin id', function (): void {
    expect(EtimsPlugin::make()->getId())->toBe('vanadi-etims');
});

it('registers etims filament resources on the panel', function (): void {
    $panel = Mockery::mock(Panel::class);
    $panel->shouldReceive('navigationGroups')->once()->andReturnSelf();
    $panel->shouldReceive('pages')->once()->andReturnSelf();
    $panel->shouldReceive('resources')->once()->andReturnSelf();

    EtimsPlugin::make()->register($panel);
    EtimsPlugin::make()->boot($panel);

    expect(true)->toBeTrue();
});
