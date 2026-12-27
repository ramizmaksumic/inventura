@props(['value' => null, 'required' => false])

<label {{ $attributes->merge(['class' => 'block font-ui text-label text-ink']) }}>
    {{ $value ?? $slot }}
    @if($required)
        <span class="text-danger" aria-hidden="true">*</span>
    @endif
</label>
