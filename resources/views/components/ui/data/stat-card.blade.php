@props([
    'label',
    'value',
    'icon' => null,
    'hint' => null,
])

{{--
    Purely presentational. Does NOT decide which numbers a role may see —
    that stays the caller's responsibility (Policy / ResolveTenant), per
    Phase 01.8 constraint "UI komponente ne smiju postati zamjena za
    serversku autorizaciju". Never pass purchase-price-derived figures to
    this component for a viewer who lacks viewPurchasePrice/
    viewStockValuation authorization.
--}}

<div {{ $attributes->merge(['class' => 'bg-surface border border-line rounded-card shadow-card p-6']) }}>
    <div class="flex items-center justify-between gap-3">
        <span class="font-ui text-caption font-medium uppercase tracking-wide text-muted">{{ $label }}</span>

        @if($icon)
            <x-ui.icon :name="$icon" class="size-5 shrink-0 text-muted" />
        @endif
    </div>

    <p class="mt-2 font-ui text-page-title text-ink">{{ $value }}</p>

    @if($hint)
        <p class="mt-1 font-ui text-caption text-muted">{{ $hint }}</p>
    @endif
</div>
