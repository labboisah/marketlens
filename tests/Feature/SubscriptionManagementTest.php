<?php

use App\Domain\Billing\Models\BillingProfile;
use App\Domain\Billing\Models\Plan;
use App\Domain\Billing\Models\Subscription;
use App\Domain\Billing\Models\SubscriptionChangeRequest;
use App\Domain\Billing\Services\SubscriptionManagementService;
use App\Domain\Devices\Models\Device;
use App\Domain\Devices\Services\ShopAppActivationService;
use App\Domain\Licensing\Models\BusinessLicenseAssociation;
use App\Domain\Licensing\Services\BusinessLicenseEntitlementService;
use App\Domain\Licensing\Services\PlanMonthlyUsageService;
use App\Domain\Synchronization\Models\SyncBatch;
use App\Domain\Synchronization\Models\SyncRecord;
use App\Domain\Tenancy\Models\Branch;
use App\Domain\Tenancy\Models\Business;
use App\Enums\AccountStatus;
use App\Enums\BranchStatus;
use App\Enums\BusinessStatus;
use App\Enums\DeviceStatus;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Livewire\Platform\Subscriptions\SubscriptionManagementPage;
use App\Livewire\Platform\Usage\UsagePage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function subscriptionOwner(): User
{
    return User::factory()->create([
        'account_status' => AccountStatus::Active,
        'email_verified_at' => now(),
    ]);
}

function subscriptionPlan(string $name, int $priceMinor, array $features): Plan
{
    $plan = Plan::query()->create([
        'name' => $name,
        'slug' => Str::slug($name).'-'.Str::random(4),
        'billing_interval' => 'monthly',
        'price_minor' => $priceMinor,
        'currency' => 'NGN',
        'trial_days' => 14,
        'sort_order' => $priceMinor,
        'is_active' => true,
    ]);

    foreach ($features as $index => $feature) {
        $plan->features()->create(['name' => $feature, 'sort_order' => $index + 1]);
    }

    return $plan;
}

function subscriptionBusiness(User $user, Plan $plan, SubscriptionStatus $status = SubscriptionStatus::Active, ?Carbon\Carbon $endsAt = null): array
{
    $business = Business::query()->create([
        'name' => 'Subscription Stores',
        'status' => BusinessStatus::Active,
        'onboarding_status' => 'completed',
        'email' => 'billing@example.test',
        'phone' => '08000000000',
    ]);
    $branch = Branch::query()->create([
        'business_id' => $business->id,
        'name' => 'Main Branch',
        'code' => 'MAIN',
        'status' => BranchStatus::Active,
        'is_head_office' => true,
    ]);
    $user->ownedBusinesses()->attach($business->id, ['role' => 'owner']);

    $subscription = Subscription::query()->create([
        'business_id' => $business->id,
        'plan_id' => $plan->id,
        'status' => $status,
        'starts_at' => now()->subMonth(),
        'ends_at' => $endsAt ?? now()->addMonth(),
    ]);

    return [$business, $branch, $subscription];
}

it('renders owner subscription management with plan usage history options and billing profile', function (): void {
    $owner = subscriptionOwner();
    $plan = subscriptionPlan('Growth', 25000, ['Sales', 'Reports', '3 Branches', '2 Business Server devices', '5 Monitoring users']);
    [$business, $branch, $subscription] = subscriptionBusiness($owner, $plan, SubscriptionStatus::Trialing, now()->addDays(10));
    BusinessLicenseAssociation::query()->create([
        'business_id' => $business->id,
        'provider' => 'kernelbridge',
        'product_code' => 'MARKETLENS',
        'license_uuid' => 'lic_subscription_page_render',
        'subscription_uuid' => 'sub_subscription_page_render',
        'status' => 'active',
        'expires_at' => now()->addYear(),
        'entitlements' => [
            'marketlens.feature.sales-cash.sales' => true,
            'marketlens.feature.monitoring-reporting.reports' => true,
            'marketlens.limit.max_server_installations' => 2,
        ],
        'provider_metadata' => ['plan_name' => 'Growth'],
    ]);
    $subscription->payments()->create([
        'amount_minor' => 25000,
        'currency' => 'NGN',
        'status' => PaymentStatus::Paid,
        'paid_at' => now(),
    ]);

    $this->actingAs($owner)
        ->withSession(['platform.business_id' => $business->id, 'platform.branch_id' => $branch->id])
        ->get(route('platform.subscription'))
        ->assertOk()
        ->assertSee('Subscription management')
        ->assertSee('Current plan')
        ->assertSee('Growth')
        ->assertSee('Usage')
        ->assertSee('Open usage screen')
        ->assertSee('Business Server installations')
        ->assertSee('Trial status')
        ->assertSee('Payment history')
        ->assertSee('Cancellation request')
        ->assertSee('Billing profile');

    $this->actingAs($owner)
        ->withSession(['platform.business_id' => $business->id, 'platform.branch_id' => $branch->id])
        ->get(route('platform.dashboard'))
        ->assertOk()
        ->assertSee(route('platform.subscription'));
});

it('displays the KernelBridge plan limits from the refreshed license projection', function (): void {
    $owner = subscriptionOwner();
    $plan = subscriptionPlan('Licensed Growth', 25000, ['Sales']);
    [$business, $branch] = subscriptionBusiness($owner, $plan);
    BusinessLicenseAssociation::query()->create([
        'business_id' => $business->id,
        'provider' => 'kernelbridge',
        'product_code' => 'MARKETLENS',
        'license_uuid' => 'lic_subscription_limits',
        'subscription_uuid' => 'sub_subscription_limits',
        'status' => 'active',
        'entitlements' => [
            'max_server_installations' => 3,
            'max_client_app_devices' => 12,
            'marketlens.limit.max_branches' => 5,
        ],
    ]);

    $this->actingAs($owner)
        ->withSession(['platform.business_id' => $business->id, 'platform.branch_id' => $branch->id])
        ->get(route('platform.subscription'))
        ->assertOk()
        ->assertSee('Business Server installations')
        ->assertSee('Business App devices')
        ->assertSee('Branches')
        ->assertSee('12')
        ->assertSee('Licensed limits');
});

it('renders a dedicated usage screen with monthly and capacity bars', function (): void {
    $owner = subscriptionOwner();
    $plan = subscriptionPlan('Usage Plan', 25000, ['Sales']);
    [$business, $branch] = subscriptionBusiness($owner, $plan);

    Livewire::actingAs($owner)
        ->test(UsagePage::class)
        ->assertOk()
        ->assertSee('Usage')
        ->assertSee('Month-to-date usage')
        ->assertSee('Licensed capacity');

    $this->withoutMiddleware()
        ->actingAs($owner)
        ->withSession(['platform.business_id' => $business->id, 'platform.branch_id' => $branch->id])
        ->get(route('platform.usage'))
        ->assertOk()
        ->assertSee('Usage')
        ->assertSee('Month-to-date usage');
});

it('lets subscription managers refresh the linked KernelBridge entitlements', function (): void {
    config(['kernelbridge.api_token' => 'test-api-credential']);
    Http::fake([
        '*/subscriptions/status*' => Http::response([
            'success' => true,
            'data' => [
                'uuid' => 'sub_subscription_page',
                'status' => 'active',
                'plan' => ['name' => 'MarketLens Sales'],
                'ends_at' => now()->addYear()->toISOString(),
            ],
        ]),
        '*/entitlements*' => Http::response([
            'success' => true,
            'data' => [
                'subscription_uuid' => 'sub_subscription_page',
                'status' => 'active',
                'entitlements' => [
                    ['key' => 'max_server_installations', 'enabled' => true, 'limit' => 2],
                ],
            ],
        ]),
    ]);

    $owner = subscriptionOwner();
    $plan = subscriptionPlan('Licensed Growth', 25000, ['Sales']);
    [$business, $branch] = subscriptionBusiness($owner, $plan);
    $license = BusinessLicenseAssociation::query()->create([
        'business_id' => $business->id,
        'provider' => 'kernelbridge',
        'product_code' => 'MARKETLENS',
        'license_uuid' => 'lic_subscription_page',
        'subscription_uuid' => 'sub_subscription_page',
        'status' => 'active',
        'entitlements' => [],
    ]);

    Livewire::actingAs($owner)
        ->test(SubscriptionManagementPage::class)
        ->assertSee('KernelBridge license')
        ->assertSee('Refresh entitlements')
        ->call('refreshKernelBridgeEntitlements')
        ->assertSee('MarketLens Sales')
        ->assertDispatched('notify');

    expect($license->fresh()->entitlements)->toBe(['max_server_installations' => 2])
        ->and($license->fresh()->provider_metadata['plan_name'])->toBe('MarketLens Sales');
});

it('shows deduplicated calendar-month usage beside the assigned plan quotas', function (): void {
    $owner = subscriptionOwner();
    $plan = subscriptionPlan('Usage Plan', 25000, ['Production', 'Services']);
    [$business, $branch] = subscriptionBusiness($owner, $plan);
    $business->forceFill(['timezone' => 'UTC'])->save();
    $device = Device::query()->create([
        'business_id' => $business->id,
        'branch_id' => $branch->id,
        'name' => 'Usage Test Server',
        'type' => 'shop_app',
        'status' => DeviceStatus::Active,
    ]);
    $batch = SyncBatch::query()->create([
        'business_id' => $business->id,
        'branch_id' => $branch->id,
        'device_id' => $device->id,
        'uuid' => (string) Str::uuid(),
    ]);
    $currentMonth = now('UTC')->startOfMonth()->addDays(2);
    $previousMonth = now('UTC')->startOfMonth()->subDay();
    $record = function (string $entity, string $uuid, int $version, Carbon\CarbonInterface $occurredAt, array $payload = []) use ($business, $branch, $device, $batch): void {
        SyncRecord::query()->create([
            'sync_batch_id' => $batch->id,
            'business_id' => $business->id,
            'branch_id' => $branch->id,
            'device_id' => $device->id,
            'record_uuid' => $uuid,
            'entity' => $entity,
            'operation' => 'upsert',
            'version' => $version,
            'idempotency_key' => (string) Str::uuid(),
            'payload_hash' => hash('sha256', $uuid.'-'.$version),
            'status' => 'accepted',
            'payload' => $payload,
            'occurred_at' => $occurredAt,
        ]);
    };

    $saleUuid = (string) Str::uuid();
    $record('sale', $saleUuid, 1, $currentMonth);
    $record('sale', $saleUuid, 2, $currentMonth->addHour());
    $record('sale', (string) Str::uuid(), 1, $currentMonth->addHours(2));
    $record('sale', (string) Str::uuid(), 1, $previousMonth);
    $record('service_order', (string) Str::uuid(), 1, $currentMonth);

    BusinessLicenseAssociation::query()->create([
        'business_id' => $business->id,
        'provider' => 'kernelbridge',
        'product_code' => 'MARKETLENS',
        'license_uuid' => 'lic_monthly_usage',
        'subscription_uuid' => 'sub_monthly_usage',
        'status' => 'active',
        'expires_at' => now()->addYear(),
        'entitlements' => [
            'marketlens.limit.max_sales_transactions' => 25,
            'marketlens.limit.max_service_orders' => 5,
        ],
    ]);

    $usage = app(PlanMonthlyUsageService::class)->forBusiness($business, app(BusinessLicenseEntitlementService::class));
    $rows = collect($usage['rows'])->keyBy(fn (array $row): string => substr($row['key'], strlen('marketlens.limit.')));

    expect($usage['period']['start'])->toBe(now('UTC')->startOfMonth()->toDateString())
        ->and($rows['max_sales_transactions']['used'])->toBe(2)
        ->and($rows['max_sales_transactions']['limit'])->toBe(25)
        ->and($rows['max_service_orders']['used'])->toBe(1)
        ->and($rows['max_service_orders']['limit'])->toBe(5);

    Livewire::actingAs($owner)
        ->test(UsagePage::class)
        ->assertSee('Month-to-date usage')
        ->assertSee('Production batches')
        ->assertSee('Service commission allocations')
        ->assertSee('Licensed capacity');
});

it('saves billing profiles and records cancellation requests without deleting business data', function (): void {
    $owner = subscriptionOwner();
    $plan = subscriptionPlan('Starter', 10000, ['Sales']);
    [$business, $branch] = subscriptionBusiness($owner, $plan);

    Livewire::actingAs($owner)
        ->test(SubscriptionManagementPage::class)
        ->set('billingName', 'Ada Stores Ltd')
        ->set('billingEmail', 'accounts@example.test')
        ->set('billingPhone', '08111111111')
        ->set('billingAddress', '1 Market Road')
        ->set('taxNumber', 'TIN-123')
        ->set('currency', 'NGN')
        ->call('saveBillingProfile')
        ->assertDispatched('notify')
        ->set('cancellationReason', 'Seasonal closure')
        ->call('requestCancellation')
        ->assertDispatched('notify');

    expect(BillingProfile::query()->where('business_id', $business->id)->where('billing_email', 'accounts@example.test')->exists())->toBeTrue()
        ->and(SubscriptionChangeRequest::query()->where('business_id', $business->id)->where('type', 'cancellation')->exists())->toBeTrue()
        ->and(Business::query()->whereKey($business->id)->exists())->toBeTrue()
        ->and(Branch::query()->whereKey($branch->id)->exists())->toBeTrue();
});

it('warns before downgrade requests when usage exceeds target plan limits', function (): void {
    $owner = subscriptionOwner();
    $basic = subscriptionPlan('Basic', 10000, ['Sales']);
    $growth = subscriptionPlan('Growth', 50000, ['Sales', 'Reports', '5 Branches', '3 Business Server devices']);
    [$business, $branch] = subscriptionBusiness($owner, $growth);
    Branch::query()->create(['business_id' => $business->id, 'name' => 'Second Branch', 'code' => 'SECOND', 'status' => BranchStatus::Active]);
    Device::query()->create(['business_id' => $business->id, 'branch_id' => $branch->id, 'name' => 'Main Business Server', 'type' => 'shop_app', 'status' => DeviceStatus::Active]);
    Device::query()->create(['business_id' => $business->id, 'branch_id' => $branch->id, 'name' => 'Backup Business Server', 'type' => 'shop_app', 'status' => DeviceStatus::Active]);

    Livewire::actingAs($owner)
        ->test(SubscriptionManagementPage::class)
        ->call('requestPlanChange', $basic->id)
        ->assertDispatched('notify');

    $request = SubscriptionChangeRequest::query()->where('business_id', $business->id)->firstOrFail();

    expect($request->type)->toBe('downgrade')
        ->and($request->warnings)->not->toBeEmpty()
        ->and(collect($request->warnings)->implode(' '))->toContain('Branches usage is 2')
        ->and(collect($request->warnings)->implode(' '))->toContain('Business Server devices usage is 2');
});

it('restricts premium features after the configurable grace period while keeping billing access', function (): void {
    config(['marketlens.billing.grace_days' => 3]);
    $owner = subscriptionOwner();
    $plan = subscriptionPlan('Sales Plan', 10000, ['Sales', 'Reports']);
    [$business, $branch] = subscriptionBusiness($owner, $plan, SubscriptionStatus::PastDue, now()->subDays(5));

    expect(app(SubscriptionManagementService::class)->allowsOperationalAccess($business->currentSubscription))->toBeFalse();

    $this->withoutMiddleware(\App\Http\Middleware\EnsureOnboardingIsCompleted::class)
        ->actingAs($owner)
        ->withSession(['platform.business_id' => $business->id, 'platform.branch_id' => $branch->id])
        ->get(route('platform.dashboard'))
        ->assertOk()
        ->assertSee('Subscription')
        ->assertDontSee(route('platform.sales'));

    $this->withoutMiddleware(\App\Http\Middleware\EnsureOnboardingIsCompleted::class)
        ->actingAs($owner)
        ->withSession(['platform.business_id' => $business->id, 'platform.branch_id' => $branch->id])
        ->get(route('platform.subscription'))
        ->assertOk()
        ->assertSee('Premium access restricted');
});

it('uses plan limits for device activation', function (): void {
    $owner = subscriptionOwner();
    $plan = subscriptionPlan('Device Growth', 30000, ['2 Business Server devices']);
    [$business, $branch] = subscriptionBusiness($owner, $plan);
    Device::query()->create(['business_id' => $business->id, 'branch_id' => $branch->id, 'name' => 'Main Business Server', 'type' => 'shop_app', 'status' => DeviceStatus::Active]);

    app(ShopAppActivationService::class)->createActivation($business, $branch, $owner, [
        'device_label' => 'Second Business Server',
        'device_type' => 'shop_app',
        'expires_at' => now()->addMinutes(30),
        'application_version_id' => null,
    ]);

    app(ShopAppActivationService::class)->createActivation($business, $branch, $owner, [
        'device_label' => 'Third Business Server',
        'device_type' => 'shop_app',
        'expires_at' => now()->addMinutes(30),
        'application_version_id' => null,
    ]);
})->throws(ValidationException::class);

it('allows device activation during the configured past-due grace period', function (): void {
    config(['marketlens.billing.grace_days' => 3]);
    $owner = subscriptionOwner();
    $plan = subscriptionPlan('Grace Device Plan', 30000, ['2 Business Server devices']);
    [$business, $branch] = subscriptionBusiness($owner, $plan, SubscriptionStatus::PastDue, now()->subDay());

    $result = app(ShopAppActivationService::class)->createActivation($business, $branch, $owner, [
        'device_label' => 'Grace Business Server',
        'device_type' => 'shop_app',
        'expires_at' => now()->addMinutes(30),
        'application_version_id' => null,
    ]);

    expect($result['activation']->exists)->toBeTrue();
});
