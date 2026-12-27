<?php

use Illuminate\Support\ViewErrorBag;

it('uses the shared KernelBridge installation layout', function (): void {
    $html = view('kernelbridge-licensing::installation', [
        'productName' => 'MarketLens',
        'businessName' => 'Example Business',
        'license' => null,
        'licenseActive' => false,
        'errors' => new ViewErrorBag,
    ])->render();

    expect($html)
        ->toContain('kb-page')
        ->toContain('Connect MarketLens to KernelBridge.')
        ->toContain('Link your business license')
        ->toContain('KernelBridge activation code');
});

it('keeps the shared server-side unavailable view for missing business access', function (): void {
    $html = view('platform.account-license-activation', [
        'productName' => 'MarketLens',
        'businessName' => null,
        'canManageLicense' => false,
        'initialAccountLink' => null,
    ])->render();

    expect($html)
        ->toContain('Your business account could not be found.')
        ->not->toContain('data-activation-fallback');
});
