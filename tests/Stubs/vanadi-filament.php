<?php

declare(strict_types=1);
use Vanadi\Filament\Events\RegisterVanadiModules;
use Vanadi\Filament\Support\ModuleRegistry;

if (! class_exists(ModuleRegistry::class, false)) {
    require_once __DIR__.'/ModuleRegistry.php';
}

if (! class_exists(RegisterVanadiModules::class, false)) {
    require_once __DIR__.'/RegisterVanadiModules.php';
}
