<?php

namespace App\Livewire\PublicSite;

use App\Domain\Billing\Models\Plan;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.public')]
#[Title('MarketLens | Retail visibility and control')]
class WelcomePage extends Component
{
    public function render(): View
    {
        $plans = Plan::query()
            ->active()
            ->orderBy('sort_order')
            ->orderByRaw("case billing_interval when 'monthly' then 1 when 'annual' then 2 else 3 end")
            ->get()
            ->groupBy('name');

        return view('livewire.public-site.welcome-page', [
            'plans' => $plans,
        ]);
    }
}
