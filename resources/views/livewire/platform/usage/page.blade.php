<div class="flex flex-col gap-6">
  <x-app.page-header
    title="Usage"
    description="Current plan capacity and month-to-date operations for {{ $business->name }}."
  />

  <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-app.card>
      <p class="text-xs font-semibold uppercase text-muted">Plan</p>
      <p class="mt-2 text-lg font-bold text-foreground">{{ $planName }}</p>
      @if ($licenseStatus)
        <p class="mt-1 text-sm capitalize text-muted">License: {{ $licenseStatus }}</p>
      @endif
    </x-app.card>

    <x-app.card>
      <p class="text-xs font-semibold uppercase text-muted">Branches</p>
      <p class="mt-2 font-mono text-3xl font-bold text-foreground">{{ number_format($usageSummary['branches']) }}</p>
    </x-app.card>

    <x-app.card>
      <p class="text-xs font-semibold uppercase text-muted">Business Servers</p>
      <p class="mt-2 font-mono text-3xl font-bold text-foreground">{{ number_format($usageSummary['shop_app_devices']) }}</p>
    </x-app.card>

    <x-app.card>
      <p class="text-xs font-semibold uppercase text-muted">Business Apps</p>
      <p class="mt-2 font-mono text-3xl font-bold text-foreground">{{ number_format($usageSummary['client_app_devices']) }}</p>
    </x-app.card>
  </section>

  <section class="grid gap-4 xl:grid-cols-2">
    <x-app.card title="Month-to-date usage" description="{{ $period['start'] }} – {{ $period['end'] }} ({{ $period['time_zone'] }})">
      @if (empty($monthlyRows))
        <x-app.empty-state title="No usage data" message="Monthly usage will appear after synchronized operations are accepted." />
      @else
        <div class="space-y-5">
          @foreach ($monthlyRows as $row)
            @php
              $limit = $row['limit'];
              $limitLabel = $limit === 'unlimited'
                ? 'Unlimited'
                : ($limit !== null ? number_format((int) $limit) : 'Not set');
              $percentage = $row['percentage'];
              $barWidth = $percentage === null ? 0 : max(4, $percentage);
            @endphp
            <div>
              <div class="mb-2 flex items-end justify-between gap-4">
                <div>
                  <p class="text-sm font-semibold text-foreground">{{ $row['label'] }}</p>
                  <p class="text-xs text-muted">Used {{ number_format($row['used']) }} of {{ $limitLabel }}</p>
                </div>
                @if ($percentage !== null)
                  <span class="font-mono text-sm font-bold text-foreground">{{ $percentage }}%</span>
                @endif
              </div>
              <div class="h-2.5 overflow-hidden rounded-full bg-surface-muted" aria-label="{{ $row['label'] }} usage">
                @if ($limit !== null)
                  <div class="h-full rounded-full bg-primary transition-[width]" style="width: {{ $barWidth }}%"></div>
                @endif
              </div>
            </div>
          @endforeach
        </div>
      @endif
    </x-app.card>

    <x-app.card title="Licensed capacity" description="Current usage against your linked plan limits">
      @if (empty($capacityRows))
        <x-app.empty-state title="No capacity limits" message="The linked plan has no configured capacity limits yet." />
      @else
        <div class="space-y-5">
          @foreach ($capacityRows as $row)
            @php
              $limit = $row['limit'];
              $limitLabel = $limit === 'unlimited'
                ? 'Unlimited'
                : (is_numeric($limit) ? number_format((int) $limit) : 'Not set');
              $percentage = $row['percentage'];
              $barWidth = $percentage === null ? 0 : max(4, $percentage);
            @endphp
            <div>
              <div class="mb-2 flex items-end justify-between gap-4">
                <div>
                  <p class="text-sm font-semibold text-foreground">{{ $row['label'] }}</p>
                  <p class="text-xs text-muted">Used {{ number_format($row['used']) }} of {{ $limitLabel }}</p>
                </div>
                @if ($percentage !== null)
                  <span class="font-mono text-sm font-bold text-foreground">{{ $percentage }}%</span>
                @endif
              </div>
              <div class="h-2.5 overflow-hidden rounded-full bg-surface-muted" aria-label="{{ $row['label'] }} capacity">
                @if ($limit !== null)
                  <div class="h-full rounded-full bg-primary transition-[width]" style="width: {{ $barWidth }}%"></div>
                @endif
              </div>
            </div>
          @endforeach
        </div>
      @endif
    </x-app.card>
  </section>
</div>
