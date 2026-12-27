@props([
    'icon' => 'inbox',
    'title',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-6 py-12 text-center']) }}>
    <span class="flex size-12 items-center justify-center rounded-full bg-canvas">
        <x-ui.icon :name="$icon" class="size-6 text-muted" />
    </span>

    <p class="mt-4 font-ui text-section-title text-ink">{{ $title }}</p>

    @if($description)
        <p class="mt-1.5 max-w-sm font-ui text-body text-muted">{{ $description }}</p>
    @endif

    @isset($actions)
        <div class="mt-6 flex items-center gap-3">{{ $actions }}</div>
    @endisset
</div>
