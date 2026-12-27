<?php

namespace App\Livewire\Platform\Services;

use App\Domain\Modules\Services\ModuleAccessService;
use App\Domain\Services\Services\SynchronizedServiceEntitlementFilter;
use App\Domain\Synchronization\Services\SynchronizedOperationalData;
use App\Domain\Tenancy\Models\Business;
use App\Domain\Tenancy\Services\BranchContext;
use App\Domain\Tenancy\Services\BusinessContext;
use App\Enums\BusinessModule;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class ServicesModulePage extends Component
{
    public function render(
        BusinessContext $businessContext,
        BranchContext $branchContext,
        ModuleAccessService $moduleAccess,
        SynchronizedServiceEntitlementFilter $entitlementFilter,
        SynchronizedOperationalData $synchronizedData,
    ): View {
        $business = Business::query()->with('branches')->findOrFail($businessContext->id());
        $branch = $business->branches->firstWhere('id', $branchContext->id());
        $presentation = $entitlementFilter->apply(
            $business,
            $synchronizedData->services($business->id, $branch?->id),
        );

        return view('livewire.platform.services.services-module-page', [
            'access' => $moduleAccess->resolve($business, BusinessModule::Services, $branch),
            'data' => $presentation['data'],
            'features' => $presentation['features'],
            'currency' => $business->default_currency,
        ])->title(BusinessModule::Services->displayName());
    }
}
