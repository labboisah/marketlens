<?php

namespace App\Domain\Services\Services;

use App\Domain\Licensing\Services\BusinessLicenseEntitlementService;
use App\Domain\Tenancy\Models\Business;

class SynchronizedServiceEntitlementFilter
{
    public function __construct(private readonly BusinessLicenseEntitlementService $entitlements) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{data: array<string, mixed>, features: array<string, bool>}
     */
    public function apply(Business $business, array $data): array
    {
        $licensed = $this->entitlements->license($business) !== null;
        $features = [
            'service_catalog' => ! $licensed || $this->entitlements->allowsAny($business, ['service catalog']),
            'services' => ! $licensed || $this->entitlements->allowsAny($business, ['services']),
            'service_commissions' => ! $licensed || $this->entitlements->allowsAny($business, ['service commissions']),
            'staff_earnings' => ! $licensed || $this->entitlements->allowsAny($business, ['staff earnings']),
            'staff_settlements' => ! $licensed || $this->entitlements->allowsAny($business, ['staff settlements']),
            'service_inventory' => ! $licensed || $this->entitlements->allowsAny($business, ['service inventory']),
        ];

        if (! $features['service_catalog']) {
            $data['services'] = collect();
            $data['summary']['services_count'] = 0;
        }
        if (! $features['services']) {
            $data['orders'] = collect();
            $data['payments'] = collect();
            $data['summary']['orders_count'] = 0;
            $data['summary']['completed_count'] = 0;
            $data['summary']['in_progress_count'] = 0;
            $data['summary']['payments_total'] = 0;
        }
        if (! $features['service_commissions']) {
            $data['allocations'] = collect();
            $data['summary']['business_share'] = 0;
            $data['summary']['staff_share'] = 0;
            $data['summary']['shareholder_share'] = 0;
        }
        if (! $features['staff_earnings']) {
            $data['staff_earnings'] = collect();
        }

        return ['data' => $data, 'features' => $features];
    }

    public function assertFeature(Business $business, string $feature): void
    {
        if ($this->entitlements->license($business)
            && ! $this->entitlements->allowsAny($business, [$feature])) {
            abort(403);
        }
    }
}
