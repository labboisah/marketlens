<?php

namespace App\Livewire\Platform\Usage;

use App\Domain\Billing\Services\SubscriptionManagementService;
use App\Domain\Licensing\Services\BusinessLicenseEntitlementService;
use App\Domain\Licensing\Services\PlanMonthlyUsageService;
use App\Domain\Tenancy\Models\Business;
use App\Domain\Tenancy\Services\BusinessContext;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class UsagePage extends Component
{
    use AuthorizesRequests;

    public function render(
        BusinessContext $businessContext,
        SubscriptionManagementService $subscriptions,
        BusinessLicenseEntitlementService $licenseEntitlements,
        PlanMonthlyUsageService $monthlyUsage,
    ): View {
        $business = auth()->user()->ownedBusinesses()
            ->with(['currentSubscription.plan.features', 'branches'])
            ->whereKey($businessContext->id() ?: auth()->user()->ownedBusinesses()->value('businesses.id'))
            ->firstOrFail();

        $this->authorize('view', $business);

        $overview = $subscriptions->overview($business);
        $license = $licenseEntitlements->license($business);
        $monthly = $monthlyUsage->forBusiness($business, $licenseEntitlements);

        $monthlyRows = collect($monthly['rows'])->map(function (array $row): array {
            $limit = $row['limit'];

            return [
                ...$row,
                'percentage' => is_numeric($limit) && (int) $limit > 0
                    ? min(100, (int) round(($row['used'] / (int) $limit) * 100))
                    : ($limit === 'unlimited' ? 0 : null),
            ];
        })->all();

        $capacityRows = $license
            ? collect([
                'branches' => ['label' => 'Branches', 'used' => (int) $overview['usage']['branches'], 'limit' => $licenseEntitlements->limit($business, 'max_branches')],
                'server_installations' => ['label' => 'Business Server installations', 'used' => (int) $overview['usage']['shop_app_devices'], 'limit' => $licenseEntitlements->limit($business, 'max_server_installations')],
                'client_app_devices' => ['label' => 'Business App devices', 'used' => (int) $overview['usage']['client_app_devices'], 'limit' => $licenseEntitlements->limit($business, 'max_client_app_devices')],
                'operational_users' => ['label' => 'Operational users', 'used' => (int) $overview['usage']['monitoring_users'], 'limit' => $licenseEntitlements->limit($business, 'max_operational_users')],
            ])
                ->filter(fn (array $row): bool => $row['limit'] !== null)
                ->map(function (array $row): array {
                    $limit = $row['limit'];

                    return [
                        ...$row,
                        'percentage' => is_numeric($limit) && (int) $limit > 0
                            ? min(100, (int) round(($row['used'] / (int) $limit) * 100))
                            : ($limit === 'unlimited' ? 0 : null),
                    ];
                })
                ->values()
                ->all()
            : collect($overview['usageRows'])->map(function (array $row): array {
                $limit = $row['limit'];

                return [
                    'label' => $row['label'],
                    'used' => $row['used'],
                    'limit' => $limit,
                    'percentage' => $limit > 0
                        ? min(100, (int) round(($row['used'] / $limit) * 100))
                        : null,
                ];
            })->all();

        $planName = $license
            ? ($licenseEntitlements->planName($license) ?? 'KernelBridge plan')
            : ($overview['plan']?->name ?? 'No plan');

        return view('livewire.platform.usage.page', [
            'business' => $business,
            'planName' => $planName,
            'licenseStatus' => $license?->status,
            'period' => $monthly['period'],
            'monthlyRows' => $monthlyRows,
            'capacityRows' => $capacityRows,
            'usageSummary' => $overview['usage'],
        ])->title('Usage');
    }
}
