<?php

namespace App\Livewire\Platform\BillingDocuments;

use App\Domain\Synchronization\Services\SynchronizedOperationalData;
use App\Domain\Tenancy\Models\Business;
use App\Domain\Tenancy\Services\BranchContext;
use App\Domain\Tenancy\Services\BusinessContext;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class BillingDocumentsMonitoringPage extends Component
{
    public function render(
        BusinessContext $businessContext,
        BranchContext $branchContext,
        SynchronizedOperationalData $synchronizedData,
    ): View {
        $business = Business::query()->with('branches')->findOrFail($businessContext->id());
        $branch = $business->branches->firstWhere('id', $branchContext->id());

        return view('livewire.platform.billing-documents.billing-documents-monitoring-page', [
            'data' => $synchronizedData->billingDocuments($business->id, $branch?->id),
            'currency' => $business->default_currency,
        ])->title('Invoices and quotations');
    }
}
