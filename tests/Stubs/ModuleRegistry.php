<?php

declare(strict_types=1);

namespace Vanadi\Filament\Support;

final class ModuleRegistry
{
    /** @var array<string, object> */
    public array $modules = [];

    public function register(object $module): void
    {
        $this->modules[$module->id()] = $module;
    }

    public function has(string $moduleId): bool
    {
        return isset($this->modules[$moduleId]);
    }
}
