<?php

use App\Domain\Licensing\Services\MarketLensEntitlementCatalog;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use KernelBridge\LicensingClient\Services\EntitlementCatalogValidator;

it('validates the MarketLens entitlement catalog and its calendar-month limits', function (): void {
    $catalog = app(MarketLensEntitlementCatalog::class)->catalog();
    $validation = app(EntitlementCatalogValidator::class)->validate($catalog, 'MARKETLENS');

    expect($validation['valid'])->toBeTrue($validation['error'] ?? 'Catalog validation failed.')
        ->and($catalog['product_code'])->toBe('MARKETLENS')
        ->and($catalog['catalog_revision'])->toBe(3)
        ->and($catalog['plans'])->toBe([]);

    $capabilities = collect($catalog['packages'])
        ->flatMap(fn (array $package): array => $package['modules'])
        ->flatMap(fn (array $module): array => $module['capabilities']);

    expect($capabilities->pluck('key')->all())
        ->toContain(
            'marketlens.feature.production.production',
            'marketlens.feature.production.machines',
            'marketlens.feature.production.staff-participation',
            'marketlens.feature.production.finished-goods',
            'marketlens.feature.services.services',
            'marketlens.feature.services.commission-rules',
            'marketlens.feature.services.staff-earnings-settlement',
            'marketlens.feature.shareholders.shareholders',
            'marketlens.limit.max_server_installations',
            'marketlens.limit.max_client_app_devices',
            'marketlens.limit.max_sales_transactions',
            'marketlens.limit.max_production_batches',
            'marketlens.limit.max_service_orders',
            'marketlens.limit.max_staff_settlements',
            'marketlens.deployment-mode.single-standalone',
            'marketlens.deployment-mode.multi-standalone',
            'marketlens.deployment-mode.network',
            'marketlens.branding.customization',
        );

    $monthlyLimits = $capabilities
        ->where('type', 'limit')
        ->filter(fn (array $capability): bool => isset($capability['period']))
        ->values();

    expect($monthlyLimits)->not->toBeEmpty();
    foreach ($monthlyLimits as $limit) {
        expect($limit['period'])->toMatchArray([
            'unit' => 'month',
            'reset' => 'calendar',
        ]);
    }
});

it('publishes the catalog only after local validation', function (): void {
    config([
        'kernelbridge.api_url' => 'https://kernelbridge.example/api/v1',
        'kernelbridge.api_token' => 'catalog-write-token',
    ]);
    Http::fake([
        'https://kernelbridge.example/api/v1/platform/entitlement-catalogs' => Http::response([
            'data' => [
                'product_code' => 'MARKETLENS',
                'catalog_revision' => 3,
                'idempotent' => false,
            ],
        ]),
    ]);

    $this->artisan('kernelbridge:publish-entitlement-catalog', ['--check-only' => true])
        ->expectsOutputToContain('Validated')
        ->assertExitCode(0);
    Http::assertNothingSent();

    $this->artisan('kernelbridge:publish-entitlement-catalog')
        ->expectsOutputToContain('Published MarketLens entitlement catalog revision 3.')
        ->assertExitCode(0);

    Http::assertSent(fn (ClientRequest $request): bool =>
        $request->url() === 'https://kernelbridge.example/api/v1/platform/entitlement-catalogs'
        && $request->hasHeader('Authorization', 'Bearer catalog-write-token')
        && ($request->data()['product_code'] ?? null) === 'MARKETLENS'
        && ($request->data()['plans'] ?? null) === []
    );
});
