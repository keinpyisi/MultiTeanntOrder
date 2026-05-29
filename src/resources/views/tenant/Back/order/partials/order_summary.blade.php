@php
  $headingText = $neutral['textStrong'] ?? 'text-gray-900';
  $subtleText = $neutral['textSubtle'] ?? 'text-gray-700';
  $mutedText = $neutral['textMuted'] ?? 'text-gray-500';
  $panelBorder = $neutral['border'] ?? 'border-gray-200';
@endphp

<div aria-labelledby="order-summary-title" aria-live="polite" class="{{ $subtleText }} space-y-4 text-sm">
  <h2 class="{{ $headingText }} text-lg font-semibold" id="order-summary-title">
    {{ tenant_trans('order_summary.text_001') }}
  </h2>

  <dl class="space-y-3">
    <div class="flex items-baseline justify-between">
      <dt>{{ tenant_trans('order_summary.text_002') }}</dt>
      <dd class="{{ $headingText }} text-right font-medium tabular-nums" x-text="(totalItemCount ?? 0) + ' 点'"></dd>
    </div>

    <div class="flex items-baseline justify-between">
      <dt>{{ tenant_trans('order_summary.text_003') }}</dt>
      <dd class="{{ $headingText }} text-right font-medium tabular-nums">
        ¥<span x-text="formatYen(totalSubtotalSum ?? 0)"></span>
      </dd>
    </div>

    <div class="flex items-baseline justify-between">
      <dt>{{ tenant_trans('order_summary.text_004') }}</dt>
      <dd class="{{ $headingText }} text-right font-medium tabular-nums">
        ¥<span x-text="formatYen(totalTaxSum ?? 0)"></span>
      </dd>
    </div>

    <div
      class="{{ $panelBorder }} {{ $headingText }} flex items-baseline justify-between border-t pt-2 text-base font-bold">
      <dt>{{ tenant_trans('order_summary.text_005') }}</dt>
      <dd class="text-right tabular-nums">
        ¥<span x-text="formatYen(totalPaymentSum ?? 0)"></span>
      </dd>
    </div>

    <div
      class="{{ $panelBorder }} {{ $mutedText }} {{ $subtleText }} flex items-baseline justify-between border-t pt-2 text-sm"
      x-cloak x-show="summaryRemainingBudget != null" x-transition:enter-end="opacity-100"
      x-transition:enter-start="opacity-0" x-transition:enter="transition ease-out duration-200">
      <dt>{{ tenant_trans('order_summary.text_006') }}</dt>
      <dd class="{{ $headingText }} text-right font-medium tabular-nums">
        ¥<span x-text="formatYen(summaryRemainingBudget ?? 0)"></span>
      </dd>
    </div>
  </dl>
</div>
