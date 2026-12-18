<?php

declare(strict_types=1);

namespace Vanadi\Filament\Events;

use Vanadi\Filament\Support\ModuleRegistry;

final class RegisterVanadiModules
{
    public function __construct(public ModuleRegistry $registry) {}
}
