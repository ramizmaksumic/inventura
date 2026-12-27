@props(['items' => []])

{{--
    @param items array<int, array{label: string, href?: string}>
    The last item is always rendered as plain (non-link) text, even if it
    carries an href, since it represents the current page.
--}}

<nav aria-label="Breadcrumb" {{ $attributes }}>
    <ol class="flex flex-wrap items-center gap-1.5 font-ui text-caption text-muted">
        @foreach($items as $index => $item)
            <li class="flex items-center gap-1.5">
                @if($index > 0)
                    <x-ui.icon name="chevron-right" class="size-3.5 text-line" />
                @endif

                @if(! empty($item['href']) && $index < count($items) - 1)
                    <a href="{{ $item['href'] }}" class="transition hover:text-ink">{{ $item['label'] }}</a>
                @else
                    <span class="font-medium text-ink" @if($index === count($items) - 1) aria-current="page" @endif>{{ $item['label'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
