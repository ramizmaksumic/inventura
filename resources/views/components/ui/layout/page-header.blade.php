@props([
    'title',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between']) }}>
    <div>
        <h1 class="font-ui text-page-title text-ink">{{ $title }}</h1>

        @if($description)
            <p class="mt-1 font-ui text-body text-muted">{{ $description }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex shrink-0 items-center gap-3">{{ $actions }}</div>
    @endisset
</div>
