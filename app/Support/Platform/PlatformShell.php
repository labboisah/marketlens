<?php

namespace App\Support\Platform;

use App\Domain\Billing\Models\Subscription;
use App\Domain\Billing\Services\SubscriptionManagementService;
use App\Domain\Licensing\Services\BusinessLicenseEntitlementService;
use App\Domain\Modules\Services\ModuleAccessService;
use App\Domain\Notifications\Models\PlatformNotification;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\Business;
use App\Domain\Tenancy\Services\BranchContext;
use App\Domain\Tenancy\Services\BusinessContext;
use App\Enums\BusinessModule;
use App\Models\User;
use Illuminate\Support\Collection;

class PlatformShell
{
    public function __construct(
        private readonly BusinessContext $businessContext,
        private readonly BranchContext $branchContext,
        private readonly SubscriptionManagementService $subscriptions,
        private readonly ModuleAccessService $moduleAccess,
        private readonly BusinessLicenseEntitlementService $licenseEntitlements,
    ) {}

    /**
     * @return array{
     *     businesses: Collection<int, Business>,
     *     branches: Collection<int, Branch>,
     *     business: ?Business,
     *     branch: ?Branch,
     *     subscription: ?Subscription,
     *     planName: ?string,
     *     navigation: array<int, NavigationItem>,
     *     featureNames: array<int, string>,
     *     unreadNotifications: int,
     * }
     */
    public function forUser(?User $user): array
    {
        if (! $user) {
            return [
                'businesses' => collect(),
                'branches' => collect(),
                'business' => null,
                'branch' => null,
                'subscription' => null,
                'planName' => null,
                'navigation' => [],
                'featureNames' => [],
                'unreadNotifications' => 0,
            ];
        }

        $businesses = $user->accessibleBusinesses();
        $business = $businesses->firstWhere('id', $this->businessContext->id()) ?? $businesses->first();
        $branches = $business?->branches->sortBy('name')->values() ?? collect();

        if ($business && ! $user->isBusinessOwner($business)) {
            $assignment = $user->monitoringAssignments()
                ->where('business_id', $business->id)
                ->where('status', 'active')
                ->whereNull('suspended_at')
                ->whereNull('revoked_at')
                ->first();

            if ($assignment && $assignment->branches()->exists()) {
                $branches = $branches->whereIn('id', $assignment->branches()->pluck('branches.id')->all())->values();
            }
        }

        $branch = $branches->firstWhere('id', $this->branchContext->id()) ?? $branches->first();
        $subscription = $business?->currentSubscription;
        $license = $business ? $this->licenseEntitlements->license($business) : null;
        $featureNames = $business
            ? ($this->licenseEntitlements->featureNames($business)
                ?? ($subscription?->plan?->features->pluck('name')->map(fn (string $name): string => strtolower($name))->all() ?? []))
            : [];
        $operationalAccess = $license
            ? $this->licenseEntitlements->isActive($license)
            : $this->subscriptions->allowsOperationalAccess($subscription);

        return [
            'businesses' => $businesses,
            'branches' => $branches,
            'business' => $business,
            'branch' => $branch,
            'subscription' => $subscription,
            'planName' => $license
                ? ($this->licenseEntitlements->planName($license) ?? 'KernelBridge plan')
                : $subscription?->plan?->name,
            'navigation' => $this->navigation($user, $business, $branch, $featureNames, $operationalAccess),
            'featureNames' => $featureNames,
            'unreadNotifications' => $business ? $this->unreadNotifications($business->id) : 0,
        ];
    }

    /**
     * @param  array<int, string>  $featureNames
     * @return array<int, NavigationItem>
     */
    private function navigation(User $user, ?Business $business, ?Branch $branch, array $featureNames, bool $operationalAccess): array
    {
        return collect($this->items())
            ->map(fn (array $item): NavigationItem => new NavigationItem(
                label: $item['label'],
                href: $item['href'],
                section: $item['section'],
                feature: $item['feature'],
                icon: $item['icon'],
                allowed: $this->featureAllowed($item['feature'], $featureNames, $operationalAccess, $business, $branch)
                    && $this->permissionAllowed($user, $business, $item['permission']),
            ))
            ->all();
    }

    /**
     * @return array<int, array{label: string, href: string, section: string, feature: string, icon: string, permission: string}>
     */
    private function items(): array
    {
        return [
            ['label' => 'Overview', 'href' => route('platform.dashboard'), 'section' => 'Business', 'feature' => 'base', 'icon' => 'layout-dashboard', 'permission' => 'view-dashboard'],
            ['label' => 'Remote Monitoring', 'href' => route('platform.branch-monitoring'), 'section' => 'Business', 'feature' => 'remote dashboard', 'icon' => 'monitor-smartphone', 'permission' => 'view-branches'],
            ['label' => 'Sales', 'href' => route('platform.sales'), 'section' => 'Sales', 'feature' => 'sales', 'icon' => 'receipt', 'permission' => 'view-sales'],
            ['label' => 'Payments', 'href' => route('platform.payments'), 'section' => 'Sales', 'feature' => 'sales', 'icon' => 'credit-card', 'permission' => 'view-sales'],
            ['label' => 'Inventory', 'href' => route('platform.inventory'), 'section' => 'Sales', 'feature' => 'inventory', 'icon' => 'package-check', 'permission' => 'view-inventory'],
            ['label' => 'Expenses', 'href' => route('platform.expenses'), 'section' => 'Sales', 'feature' => 'expenses', 'icon' => 'wallet-cards', 'permission' => 'view-expenses'],
            ['label' => 'Customers', 'href' => route('platform.customer-debts'), 'section' => 'Sales', 'feature' => 'customer debts', 'icon' => 'users', 'permission' => 'view-customer-debts'],
            ['label' => 'Purchase & Supplier', 'href' => route('platform.purchases'), 'section' => 'Sales', 'feature' => 'purchases', 'icon' => 'truck', 'permission' => 'view-suppliers'],
            ['label' => 'Cashier & Staff', 'href' => route('platform.staff-performance'), 'section' => 'Sales', 'feature' => 'cashier shifts', 'icon' => 'user-check', 'permission' => 'view-cashiers'],
            ['label' => 'Branch Performance', 'href' => route('platform.branch-monitoring'), 'section' => 'Monitoring', 'feature' => 'remote dashboard', 'icon' => 'bar-chart-3', 'permission' => 'view-branches'],
            ['label' => 'Branches', 'href' => route('platform.branches'), 'section' => 'Control', 'feature' => 'base', 'icon' => 'building-2', 'permission' => 'view-branches'],
            ['label' => 'Backups & Restore', 'href' => route('platform.restore-points'), 'section' => 'Control', 'feature' => 'base', 'icon' => 'database', 'permission' => 'backups.view'],
            ['label' => 'Devices', 'href' => route('platform.devices'), 'section' => 'Control', 'feature' => 'base', 'icon' => 'monitor', 'permission' => 'view-devices'],
            ['label' => 'Synchronization', 'href' => route('platform.synchronization'), 'section' => 'Control', 'feature' => 'base', 'icon' => 'refresh-cw', 'permission' => 'view-synchronization'],
            ['label' => 'Alerts', 'href' => route('platform.notifications'), 'section' => 'Control', 'feature' => 'security alerts', 'icon' => 'bell-ring', 'permission' => 'view-alerts'],
            ['label' => 'Reports', 'href' => route('platform.reports'), 'section' => 'Insights', 'feature' => 'reports', 'icon' => 'bar-chart-3', 'permission' => 'export-reports'],
            ['label' => 'Invoices and quotations', 'href' => route('platform.billing-documents'), 'section' => 'Insights', 'feature' => 'reports', 'icon' => 'files', 'permission' => 'export-reports'],
            ['label' => 'Production Overview', 'href' => route('platform.production', ['section' => 'all']), 'section' => 'Production', 'feature' => 'module:production', 'icon' => 'clipboard-list', 'permission' => 'view-production'],
            ['label' => 'Machines', 'href' => route('platform.production', ['section' => 'machines']), 'section' => 'Production', 'feature' => 'module:production|production machines', 'icon' => 'package-check', 'permission' => 'view-production'],
            ['label' => 'Items', 'href' => route('platform.production', ['section' => 'items']), 'section' => 'Production', 'feature' => 'module:production|production materials', 'icon' => 'package-check', 'permission' => 'view-production'],
            ['label' => 'Production', 'href' => route('platform.production', ['section' => 'batches']), 'section' => 'Production', 'feature' => 'module:production|production', 'icon' => 'package-check', 'permission' => 'view-production'],
            ['label' => 'Product Performance', 'href' => route('platform.production', ['section' => 'performance']), 'section' => 'Production', 'feature' => 'module:production|production', 'icon' => 'chart-no-axes-combined', 'permission' => 'view-production'],
            ['label' => 'Production Costs', 'href' => route('platform.production', ['section' => 'costs']), 'section' => 'Production', 'feature' => 'module:production|production', 'icon' => 'wallet-cards', 'permission' => 'view-production-finance'],
            ['label' => 'Items Consumption', 'href' => route('platform.production', ['section' => 'consumption']), 'section' => 'Production', 'feature' => 'module:production|production materials', 'icon' => 'list-checks', 'permission' => 'view-production'],
            ['label' => 'Expense Analysis', 'href' => route('platform.production', ['section' => 'expense-analysis']), 'section' => 'Production', 'feature' => 'module:production|expenses', 'icon' => 'chart-pie', 'permission' => 'view-production-finance'],
            ['label' => 'Machine Utilization', 'href' => route('platform.production', ['section' => 'machine-utilization']), 'section' => 'Production', 'feature' => 'module:production|production machines', 'icon' => 'settings-2', 'permission' => 'view-production'],
            ['label' => 'Store', 'href' => route('platform.production', ['section' => 'store']), 'section' => 'Production', 'feature' => 'module:production|production finished goods', 'icon' => 'package-check', 'permission' => 'view-production'],
            ['label' => 'Expenses', 'href' => route('platform.production', ['section' => 'expenses']), 'section' => 'Production', 'feature' => 'module:production|expenses', 'icon' => 'package-check', 'permission' => 'view-production-finance'],
            ['label' => 'Benefits', 'href' => route('platform.production', ['section' => 'benefits']), 'section' => 'Production', 'feature' => 'module:production|production commission allocation+production earnings settlement', 'icon' => 'package-check', 'permission' => 'view-production-finance'],
            ['label' => 'Sharing Rules', 'href' => route('platform.production', ['section' => 'sharing-rules']), 'section' => 'Production', 'feature' => 'module:production|production commission allocation', 'icon' => 'package-check', 'permission' => 'view-production'],
            ['label' => 'Staff Benefits', 'href' => route('platform.production', ['section' => 'staff']), 'section' => 'Production', 'feature' => 'module:production|production commission allocation', 'icon' => 'package-check', 'permission' => 'view-production-finance'],
            ['label' => 'Machine Benefits', 'href' => route('platform.production', ['section' => 'machine-benefits']), 'section' => 'Production', 'feature' => 'module:production|production commission allocation', 'icon' => 'cog', 'permission' => 'view-production-finance'],
            ['label' => 'Business Benefits', 'href' => route('platform.production', ['section' => 'business-benefits']), 'section' => 'Production', 'feature' => 'module:production|production commission allocation', 'icon' => 'landmark', 'permission' => 'view-production-finance'],
            ['label' => 'Production Sync', 'href' => route('platform.production', ['section' => 'sync']), 'section' => 'Production', 'feature' => 'module:production|production', 'icon' => 'refresh-cw', 'permission' => 'view-production'],
            ['label' => 'Services', 'href' => route('platform.services').'#catalogue', 'section' => 'Services', 'feature' => 'module:services|service catalog', 'icon' => 'hand-coins', 'permission' => 'view-sales'],
            ['label' => 'Service work', 'href' => route('platform.services').'#orders', 'section' => 'Services', 'feature' => 'module:services|services', 'icon' => 'hand-coins', 'permission' => 'view-sales'],
            ['label' => 'Revenue and shares', 'href' => route('platform.services').'#revenue', 'section' => 'Services', 'feature' => 'module:services|service commissions', 'icon' => 'hand-coins', 'permission' => 'view-sales'],
            ['label' => 'Shareholders and Profit Distribution', 'href' => route('platform.shareholders'), 'section' => 'Insights', 'feature' => 'module:shareholders', 'icon' => 'landmark', 'permission' => 'export-reports'],
            ['label' => 'Monitoring Users', 'href' => route('platform.monitoring-users'), 'section' => 'Account', 'feature' => 'base', 'icon' => 'user-plus', 'permission' => 'manage-monitoring-users'],
            ['label' => 'Subscription', 'href' => route('platform.subscription'), 'section' => 'Account', 'feature' => 'base', 'icon' => 'badge-dollar-sign', 'permission' => 'manage-subscription'],
            ['label' => 'Usage', 'href' => route('platform.usage'), 'section' => 'Account', 'feature' => 'base', 'icon' => 'chart-column-increasing', 'permission' => 'manage-subscription'],
            ['label' => 'Settings', 'href' => route('platform.settings'), 'section' => 'Account', 'feature' => 'base', 'icon' => 'settings', 'permission' => 'manage-business-settings'],
            ['label' => 'Support', 'href' => route('platform.support'), 'section' => 'Account', 'feature' => 'base', 'icon' => 'life-buoy', 'permission' => 'view-dashboard'],
        ];
    }

    /** @param array<int, string> $featureNames */
    private function featureAllowed(string $feature, array $featureNames, bool $operationalAccess, ?Business $business, ?Branch $branch): bool
    {
        if ($feature === 'base') {
            return true;
        }

        if (! $operationalAccess) {
            return false;
        }

        if (str_starts_with($feature, 'module:')) {
            [$moduleName, $requiredFeature] = array_pad(explode('|', substr($feature, 7), 2), 2, null);
            if ($business === null || ! $this->moduleAccess->available($business, BusinessModule::from($moduleName), $branch)) {
                return false;
            }

            return $requiredFeature === null
                || collect(explode('+', $requiredFeature))->every(fn (string $required): bool => $this->matchesFeature($required, $featureNames, $business));
        }

        return $this->matchesFeature($feature, $featureNames, $business);
    }

    /** @param array<int, string> $featureNames */
    private function matchesFeature(string $required, array $featureNames, ?Business $business): bool
    {
        $licensed = $business !== null && $this->licenseEntitlements->license($business) !== null;

        return collect($featureNames)->contains(fn (string $name): bool => $licensed
            ? strtolower($name) === strtolower($required)
            : str_contains(strtolower($name), strtolower($required)));
    }

    private function permissionAllowed(User $user, ?Business $business, string $permission): bool
    {
        return ! $business || $user->hasBusinessPermission($business, $permission);
    }

    private function unreadNotifications(int $businessId): int
    {
        return PlatformNotification::query()
            ->where('business_id', $businessId)
            ->whereNull('read_at')
            ->count();
    }
}
