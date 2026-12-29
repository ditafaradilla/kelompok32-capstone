{{-- Judul bab di tengah. <x-ui::section-heading label="..." title="..." description="..." /> --}}
@props(['title', 'label' => null, 'description' => null])
<div {{ $attributes->class('mx-auto max-w-2xl space-y-2 text-center') }} data-reveal>
    @if($label)
        <p class="text-ui-small font-semibold text-ui-primary">{{ $label }}</p>
    @endif
    <h2 class="text-3xl font-semibold text-ui-foreground sm:text-5xl sm:leading-tight">{{ $title }}</h2>
    @if($description)
        <p class="text-ui-body text-ui-secondary">{{ $description }}</p>
    @endif
</div>
