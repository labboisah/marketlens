<div class="flex flex-col gap-6">
  <x-app.page-header
    title="Invoices, quotations, and inventory usage"
    description="Read-only business documents and service material usage synchronized from the selected branch."
  >
    <x-slot:actions>
      <x-app.status-badge tone="success">Synchronized data</x-app.status-badge>
    </x-slot:actions>
  </x-app.page-header>

  <x-app.stale-data-warning :last-synced-at="$data['summary']['last_sync']?->diffForHumans() ?? 'Awaiting first document sync'" />

  <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
    @foreach ([
      'Invoices' => number_format($data['summary']['invoice_count']),
      'Issued invoices' => number_format($data['summary']['issued_invoice_count']),
      'Receivables' => $currency.' '.number_format($data['summary']['outstanding_minor'] / 100, 2),
      'Quotations' => number_format($data['summary']['quotation_count']),
      'Accepted quotations' => number_format($data['summary']['accepted_quotation_count']),
      'Materials issued' => number_format($data['summary']['usage_quantity'], 3),
      'Material returns' => number_format($data['summary']['returned_quantity'], 3),
    ] as $label => $value)
      <x-app.card><p class="text-sm font-medium text-muted">{{ $label }}</p><p class="mt-2 font-mono text-2xl font-bold">{{ $value }}</p></x-app.card>
    @endforeach
  </section>

  <x-app.card title="Invoices and receivables" description="Account numbers are intentionally excluded from cloud synchronization.">
    <x-app.table density="compact">
      <thead><tr><th>Invoice</th><th>Status</th><th>Payment</th><th>Due</th><th>Total</th><th>Paid</th><th>Balance</th><th>Account</th></tr></thead>
      <tbody>
        @forelse ($data['invoices'] as $invoice)
          <tr>
            <td class="font-semibold">{{ $invoice['number'] ?? $invoice['_record_uuid'] }}</td>
            <td>{{ str($invoice['status'] ?? 'unknown')->replace('_', ' ')->title() }}</td>
            <td>{{ str($invoice['watermark'] ?? '—')->title() }}</td>
            <td>{{ $invoice['due_date'] ?? '—' }}</td>
            <td class="font-mono">{{ $currency }} {{ number_format(((int) ($invoice['total_minor'] ?? 0)) / 100, 2) }}</td>
            <td class="font-mono">{{ $currency }} {{ number_format(((int) ($invoice['paid_minor'] ?? 0)) / 100, 2) }}</td>
            <td class="font-mono">{{ $currency }} {{ number_format(((int) ($invoice['balance_minor'] ?? 0)) / 100, 2) }}</td>
            <td>{{ $invoice['bank_name'] ?? $invoice['bank_account_name'] ?? '—' }}</td>
          </tr>
        @empty
          <tr><td colspan="8"><x-app.empty-state title="No synchronized invoices" message="Issued and draft invoices appear after the Business Server synchronizes." /></td></tr>
        @endforelse
      </tbody>
    </x-app.table>
  </x-app.card>

  <x-app.card title="Quotations" description="Review offer status and totals without editing the Business Server record.">
    <x-app.table density="compact">
      <thead><tr><th>Quotation</th><th>Status</th><th>Valid until</th><th>Total</th><th>VAT</th><th>Last sync</th></tr></thead>
      <tbody>
        @forelse ($data['quotations'] as $quotation)
          <tr>
            <td class="font-semibold">{{ $quotation['number'] ?? $quotation['_record_uuid'] }}</td>
            <td>{{ str($quotation['status'] ?? 'unknown')->replace('_', ' ')->title() }}</td>
            <td>{{ $quotation['valid_until'] ?? '—' }}</td>
            <td class="font-mono">{{ $currency }} {{ number_format(((int) ($quotation['total_minor'] ?? 0)) / 100, 2) }}</td>
            <td class="font-mono">{{ $currency }} {{ number_format(((int) ($quotation['vat_minor'] ?? 0)) / 100, 2) }}</td>
            <td>{{ $quotation['_occurred_at']?->diffForHumans() }}</td>
          </tr>
        @empty
          <tr><td colspan="6"><x-app.empty-state title="No synchronized quotations" message="Quotation activity appears here after synchronization." /></td></tr>
        @endforelse
      </tbody>
    </x-app.table>
  </x-app.card>

  <x-app.card title="Service inventory usage" description="Material issue and return movements associated with service orders.">
    <x-app.table density="compact">
      <thead><tr><th>Type</th><th>Service order</th><th>Item</th><th>Warehouse</th><th>Quantity</th><th>Created</th></tr></thead>
      <tbody>
        @foreach ($data['inventory_usage'] as $item)
          <tr>
            <td>Issued</td>
            <td class="font-mono text-xs">{{ $item['order_uuid'] ?? '—' }}</td>
            <td>{{ $item['product_name'] ?? $item['product_uuid'] ?? 'Item' }}</td>
            <td>{{ $item['warehouse_name'] ?? '—' }}</td>
            <td class="font-mono">{{ number_format((float) ($item['quantity'] ?? 0), 3) }} {{ $item['unit_code'] ?? '' }}</td>
            <td>{{ $item['_occurred_at']?->diffForHumans() }}</td>
          </tr>
        @endforeach
        @foreach ($data['inventory_returns'] as $item)
          <tr>
            <td>Returned</td>
            <td class="font-mono text-xs">{{ $item['order_uuid'] ?? '—' }}</td>
            <td>{{ $item['product_name'] ?? $item['product_uuid'] ?? 'Item' }}</td>
            <td>{{ $item['warehouse_name'] ?? '—' }}</td>
            <td class="font-mono">{{ number_format((float) ($item['quantity'] ?? 0), 3) }} {{ $item['unit_code'] ?? '' }}</td>
            <td>{{ $item['_occurred_at']?->diffForHumans() }}</td>
          </tr>
        @endforeach
        @if ($data['inventory_usage']->isEmpty() && $data['inventory_returns']->isEmpty())
          <tr><td colspan="6"><x-app.empty-state title="No synchronized usage" message="Service material issue and return records appear here after synchronization." /></td></tr>
        @endif
      </tbody>
    </x-app.table>
  </x-app.card>
</div>
