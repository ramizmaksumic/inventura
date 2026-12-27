{{-- A single <th> header cell. Wrap a row of these in a plain <thead><tr>...</tr></thead>. --}}

<th {{ $attributes->merge(['scope' => 'col', 'class' => 'bg-canvas px-4 py-3 text-left font-ui text-caption font-semibold uppercase tracking-wide text-muted']) }}>
    {{ $slot }}
</th>
