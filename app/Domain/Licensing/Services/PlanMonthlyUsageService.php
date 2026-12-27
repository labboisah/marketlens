<?php

namespace App\Domain\Licensing\Services;

use App\Domain\Reporting\Models\ReportExport;
use App\Domain\Synchronization\Models\SyncRecord;
use App\Domain\Tenancy\Models\Business;
use Carbon\CarbonImmutable;

class PlanMonthlyUsageService
{
    /**
     * @return array{period: array{start: string, end: string, time_zone: string}, rows: list<array{key: string, label: string, used: int, limit: int|string|null}>}
     */
    public function forBusiness(Business $business, BusinessLicenseEntitlementService $entitlements): array
    {
        $timeZone = $business->timezone ?: (string) config('app.timezone', 'UTC');
        $periodStart = CarbonImmutable::now($timeZone)->startOfMonth();
        $periodEnd = $periodStart->addMonth();
        $startUtc = $periodStart->utc();
        $endUtc = $periodEnd->utc();

        $recordCount = fn (array $entities, ?string $jsonField = null, ?string $jsonValue = null): int => SyncRecord::query()
            ->withoutGlobalScopes()
            ->where('business_id', $business->id)
            ->whereIn('entity', $entities)
            ->where('status', 'accepted')
            ->where('operation', '!=', 'delete')
            ->where('occurred_at', '>=', $startUtc)
            ->where('occurred_at', '<', $endUtc)
            ->when($jsonField && $jsonValue, fn ($query) => $query->whereJsonContains('payload->'.$jsonField, $jsonValue))
            ->distinct('record_uuid')
            ->count('record_uuid');

        $usedByKey = [
            'max_sales_transactions' => $recordCount(['sale']),
            'max_purchases' => $recordCount(['purchase']),
            'max_expenses' => $recordCount(['expense']),
            'max_production_batches' => $recordCount(['production_record'], 'kind', 'batch'),
            'max_service_orders' => $recordCount(['service_order']),
            'max_service_commissions' => $recordCount(['service_revenue_allocation']),
            'max_staff_earning_transactions' => $recordCount(['staff_earning_transaction']),
            'max_staff_settlements' => $recordCount(['staff_earning_transaction'], 'type', 'settlement_payment')
                + $recordCount(['production_record'], 'kind', 'settlement'),
            'max_report_exports' => ReportExport::query()
                ->where('business_id', $business->id)
                ->where('created_at', '>=', $startUtc)
                ->where('created_at', '<', $endUtc)
                ->count(),
        ];
        $labels = [
            'max_sales_transactions' => 'Sales transactions',
            'max_purchases' => 'Purchases',
            'max_expenses' => 'Expenses',
            'max_production_batches' => 'Production batches',
            'max_service_orders' => 'Service orders',
            'max_service_commissions' => 'Service commission allocations',
            'max_staff_earning_transactions' => 'Staff earning transactions',
            'max_staff_settlements' => 'Staff settlements',
            'max_report_exports' => 'Report exports',
        ];

        $rows = [];
        foreach ($labels as $key => $label) {
            $rows[] = [
                'key' => 'marketlens.limit.'.$key,
                'label' => $label,
                'used' => $usedByKey[$key],
                'limit' => $entitlements->limit($business, $key),
            ];
        }

        return [
            'period' => [
                'start' => $periodStart->toDateString(),
                'end' => $periodEnd->subDay()->toDateString(),
                'time_zone' => $timeZone,
            ],
            'rows' => $rows,
        ];
    }
}
