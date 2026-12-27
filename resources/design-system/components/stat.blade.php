{{-- <x-ui::stat value="6" label="pilihan ukuran" /> --}}
@props(['value', 'label'])
<div {{ $attributes->class('text-center') }} data-reveal>
    <p class="text-2xl font-semibold text-ui-foreground tabular-nums sm:text-3xl">{{ $value }}</p>
    <p class="text-ui-small text-ui-muted">{{ $label }}</p>
</div>
