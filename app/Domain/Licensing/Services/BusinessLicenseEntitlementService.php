<?php

namespace App\Domain\Licensing\Services;

use App\Domain\Licensing\Models\BusinessLicenseAssociation;
use App\Domain\Tenancy\Models\Business;
use App\Enums\BusinessModule;

class BusinessLicenseEntitlementService
{
    public function license(Business $business): ?BusinessLicenseAssociation
    {
        return $business->kernelbridgeLicense()->first();
    }

    public function isActive(BusinessLicenseAssociation $license): bool
    {
        $status = strtolower($license->status);

        if (! in_array($status, ['active', 'trial', 'grace'], true)) {
            return false;
        }

        $effectiveExpiry = $status === 'grace'
            ? ($license->grace_expires_at ?? $license->expires_at)
            : $license->expires_at;

        return $effectiveExpiry === null || $effectiveExpiry->isFuture();
    }

    public function businessHasActiveLicense(Business $business): bool
    {
        $license = $this->license($business);

        return $license !== null && $this->isActive($license);
    }

    /** @return array<int, string>|null Null means no KernelBridge license is linked. */
    public function featureNames(Business $business): ?array
    {
        $license = $this->license($business);

        if (! $license) {
            return null;
        }

        if (! $this->isActive($license)) {
            return [];
        }

        $entitlements = (array) $license->entitlements;
        $features = [];
        $featureNamesByGrant = [
            'marketlens.feature.sales-cash.sales' => ['sales', 'payments'],
            'marketlens.feature.sales-cash.cashier-shifts' => ['cashier shifts', 'cashier settlement'],
            'marketlens.feature.sales-cash.customer-debts' => ['customer debts'],
            'marketlens.feature.inventory-supply.inventory' => ['inventory', 'stock'],
            'marketlens.feature.inventory-supply.purchases' => ['purchases', 'suppliers'],
            'marketlens.feature.inventory-supply.expenses' => ['expenses'],
            'marketlens.feature.production.production' => ['production'],
            'marketlens.feature.production.machines' => ['production machines'],
            'marketlens.feature.production.staff-participation' => ['production staff'],
            'marketlens.feature.production.materials-and-recipes' => ['production materials', 'production recipes'],
            'marketlens.feature.production.finished-goods' => ['production finished goods'],
            'marketlens.feature.production.commission-allocation' => ['production commission allocation'],
            'marketlens.feature.production.earnings-settlement' => ['production earnings settlement'],
            'marketlens.feature.services.services' => ['services'],
            'marketlens.feature.services.service-catalog' => ['service catalog'],
            'marketlens.feature.services.staff-assignment' => ['service staff'],
            'marketlens.feature.services.commission-rules' => ['service commissions'],
            'marketlens.feature.services.staff-earnings-ledger' => ['staff earnings'],
            'marketlens.feature.services.staff-earnings-settlement' => ['staff settlements'],
            'marketlens.feature.services.inventory-usage' => ['service inventory'],
            'marketlens.feature.shareholders.shareholders' => ['module:shareholders', 'shareholders and profit distribution', 'shareholder management'],
            'marketlens.feature.monitoring-reporting.monitoring' => ['remote dashboard'],
            'marketlens.feature.monitoring-reporting.reports' => ['reports'],
        ];

        foreach ($featureNamesByGrant as $grant => $names) {
            $legacyGrant = $this->legacyFeatureGrant($grant);
            if ($this->granted($entitlements[$grant] ?? $entitlements[$legacyGrant] ?? false)) {
                $features = [...$features, ...$names];
            }
        }

        if ($this->granted($entitlements['mode_sales'] ?? false)) {
            $features = [...$features, 'sales', 'payments', 'inventory', 'expenses', 'customer debts', 'purchases', 'suppliers', 'cashier settlement', 'reports', 'remote dashboard'];
        }
        if ($this->granted($entitlements['mode_production'] ?? false)) {
            $features = [...$features, 'production', 'inventory', 'purchases', 'suppliers', 'expenses', 'reports', 'remote dashboard'];
        }
        if ($this->granted($entitlements['mode_services'] ?? false)) {
            $features = [...$features, 'services', 'expenses', 'reports', 'remote dashboard'];
        }
        if ($this->granted($entitlements['module_shareholders'] ?? false)) {
            $features = [...$features, 'module:shareholders', 'shareholders and profit distribution', 'shareholder management'];
        }

        return array_values(array_unique($features));
    }

    public function allowsMode(Business $business, BusinessModule $module): ?bool
    {
        $license = $this->license($business);

        if (! $license) {
            return null;
        }

        if (! $this->isActive($license)) {
            return false;
        }

        $keys = match ($module) {
            BusinessModule::Production => ['marketlens.module.production', 'marketlens.feature.production.production', 'mode_production'],
            BusinessModule::Services => ['marketlens.module.services', 'marketlens.feature.services.services', 'mode_services'],
            BusinessModule::Shareholders => ['marketlens.module.shareholders', 'marketlens.feature.shareholders.shareholders', 'module_shareholders'],
        };

        foreach ($keys as $key) {
            if (array_key_exists($key, (array) $license->entitlements)) {
                return $this->granted($license->entitlements[$key]);
            }
        }

        return false;
    }

    /**
     * @return list<array{key: string, label: string, description: string, available: bool}>
     */
    public function deploymentModes(Business $business): array
    {
        $entitlements = $this->effectiveEntitlements($business);

        return collect(config('entitlement_framework.deployment_modes', []))
            ->map(fn (array $mode, string $key): array => [
                'key' => $key,
                'label' => $mode['label'],
                'description' => $mode['description'],
                'available' => ($entitlements[$mode['grant']] ?? false) === true,
            ])
            ->values()
            ->all();
    }

    public function allowsDeploymentMode(Business $business, string $mode): bool
    {
        $selectedMode = collect($this->deploymentModes($business))->firstWhere('key', $mode);

        return is_array($selectedMode) && $selectedMode['available'];
    }

    public function limit(Business $business, string $key): int|string|null
    {
        $license = $this->license($business);

        if (! $license || ! $this->isActive($license)) {
            return null;
        }

        $entitlements = (array) $license->entitlements;
        $canonicalKey = str_starts_with($key, 'marketlens.limit.')
            ? $key
            : 'marketlens.limit.'.$key;
        $value = $entitlements[$canonicalKey] ?? $entitlements[$key] ?? null;

        if (is_array($value)) {
            $value = $value['value'] ?? $value['limit'] ?? null;
        }

        return is_numeric($value) || $value === 'unlimited' ? $value : null;
    }

    /**
     * @return array<string, bool|int|float|string|null>
     */
    public function effectiveEntitlements(Business $business): array
    {
        $license = $this->license($business);
        if (! $license) {
            return [];
        }

        $source = (array) $license->entitlements;
        $active = $this->isActive($license);
        $legacyFeatureGroups = [
            'mode_sales' => [
                'sales', 'cashier_shifts', 'customer_debts', 'inventory', 'purchases',
                'expenses', 'monitoring', 'reports',
            ],
            'mode_production' => [
                'production', 'production_machines', 'production_staff', 'production_materials',
                'production_goods', 'production_sharing', 'production_settlements',
                'inventory', 'purchases', 'expenses', 'monitoring', 'reports',
            ],
            'mode_services' => [
                'services', 'service_catalog', 'service_staff', 'service_commissions',
                'staff_earnings', 'staff_settlements', 'service_inventory', 'expenses',
                'monitoring', 'reports',
            ],
            'module_shareholders' => ['shareholders'],
        ];
        $result = [];
        foreach ((array) config('entitlement_framework.feature_capabilities', []) as $legacyKey => $key) {
            $legacyGrant = collect($legacyFeatureGroups)
                ->filter(fn (array $features): bool => in_array($legacyKey, $features, true))
                ->keys()
                ->contains(fn (string $legacyMode): bool => $this->granted($source[$legacyMode] ?? false));
            $value = $active
                ? ($source[$key] ?? $source[$legacyKey] ?? $legacyGrant)
                : false;
            $result[$key] = $this->granted($value);
        }
        foreach ((array) config('entitlement_framework.module_capabilities', []) as $module => $key) {
            $legacyKey = match ($module) {
                'production' => 'mode_production',
                'services' => 'mode_services',
                'shareholders' => 'module_shareholders',
                default => '',
            };
            $legacyGroup = match ($module) {
                'sales-cash' => ['mode_sales'],
                'inventory-supply' => ['mode_sales', 'mode_production'],
                'monitoring-reporting' => ['mode_sales', 'mode_production', 'mode_services'],
                default => $legacyKey !== '' ? [$legacyKey] : [],
            };
            $legacyGrant = collect($legacyGroup)->contains(fn (string $grant): bool => $this->granted($source[$grant] ?? false));
            $value = $active ? ($source[$key] ?? ($legacyKey !== '' ? ($source[$legacyKey] ?? $legacyGrant) : $legacyGrant)) : false;
            $result[$key] = $this->granted($value);
        }
        foreach (array_keys((array) config('entitlement_framework.limit_capabilities', [])) as $key) {
            $legacyKey = str_starts_with($key, 'marketlens.limit.') ? substr($key, strlen('marketlens.limit.')) : $key;
            $result[$key] = $active ? $this->limit($business, $legacyKey) : null;
        }

        return $result;
    }

    /**
     * @return list<array{key: string, name: string, description: string, type: string, available: bool, value: bool|int|float|string|null}>
     */
    public function featureCatalog(Business $business): array
    {
        $entitlements = $this->effectiveEntitlements($business);
        $capabilities = collect((new MarketLensEntitlementCatalog)->catalog()['packages'])
            ->flatMap(fn (array $package): array => collect($package['modules'])
                ->flatMap(fn (array $module): array => $module['capabilities'])
                ->all())
            ->values();

        return $capabilities->map(function (array $capability) use ($entitlements): array {
            $key = $capability['key'];
            $value = $entitlements[$key] ?? null;
            $isLimit = ($capability['type'] ?? null) === 'limit';

            return [
                'key' => $key,
                'name' => str($key)->afterLast('.')->replace(['-', '_'], ' ')->title()->toString(),
                'description' => $capability['description'],
                'type' => $capability['type'],
                'available' => $isLimit ? $value !== null : $value === true,
                'value' => $value,
            ];
        })->all();
    }

    private function granted(mixed $value): bool
    {
        if (is_array($value)) {
            return ($value['enabled'] ?? false) === true;
        }

        return in_array($value, [true, 1, '1', 'true', 'enabled'], true);
    }

    private function legacyFeatureGrant(string $key): string
    {
        $legacyKey = array_search($key, (array) config('entitlement_framework.feature_capabilities', []), true);

        return is_string($legacyKey) ? $legacyKey : '';
    }

    /** @param array<int, string> $needles */
    public function allowsAny(Business $business, array $needles): bool
    {
        $licensed = $this->license($business) !== null;
        $features = $this->featureNames($business);

        if ($features === null) {
            $business->loadMissing('currentSubscription.plan.features');
            $features = $business->currentSubscription?->plan?->features
                ->pluck('name')
                ->map(fn (string $name): string => strtolower($name))
                ->all() ?? [];
        }

        return collect($features)->contains(fn (string $feature): bool => collect($needles)
            ->contains(fn (string $needle): bool => $licensed
                ? strtolower($feature) === strtolower($needle)
                : str_contains(strtolower($feature), strtolower($needle))));
    }

    /** @param array<int, string> $needles */
    public function allowsAll(Business $business, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (! $this->allowsAny($business, [$needle])) {
                return false;
            }
        }

        return true;
    }

    public function planName(BusinessLicenseAssociation $license): ?string
    {
        $name = data_get($license->provider_metadata, 'plan_name');

        return is_string($name) && $name !== '' ? $name : null;
    }
}
