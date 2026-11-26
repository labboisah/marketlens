<?php

it('shows a visible fallback until the activation interface mounts', function (): void {
    $html = view('platform.account-license-activation', [
        'productName' => 'MarketLens',
        'businessName' => 'Example Business',
        'canManageLicense' => true,
        'initialAccountLink' => null,
    ])->render();

    expect($html)
        ->toContain('data-activation-fallback')
        ->toContain('Loading account activation...')
        ->toContain('JavaScript is required to use account activation.');
});

it('keeps the server-side access message when no business is available', function (): void {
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
