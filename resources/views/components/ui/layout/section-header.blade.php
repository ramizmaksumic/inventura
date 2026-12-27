@props([
    'title',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'flex items-center justify-between gap-4']) }}>
    <div>
        <h2 class="font-ui text-section-title text-ink">{{ $title }}</h2>

        @if($description)
            <p class="mt-1 font-ui text-caption text-muted">{{ $description }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex shrink-0 items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
