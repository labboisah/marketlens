<?php

namespace App\Domain\Modules\Data;

use App\Enums\BusinessModule;

readonly class ModuleAccessResult
{
    public function __construct(
        public BusinessModule $module,
        public bool $planAllows,
        public bool $businessEnabled,
        public bool $branchEnabled,
        public bool $available,
        public string $source,
        public ?string $branchStatus,
        public ?string $reason,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'module' => $this->module->value,
            'display_name' => $this->module->displayName(),
            'plan_allows' => $this->planAllows,
            'business_enabled' => $this->businessEnabled,
            'branch_enabled' => $this->branchEnabled,
            'available' => $this->available,
            'source' => $this->source,
            'branch_status' => $this->branchStatus,
            'reason' => $this->reason,
        ];
    }
}
