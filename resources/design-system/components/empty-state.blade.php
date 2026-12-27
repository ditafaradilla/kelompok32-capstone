{{-- <x-ui::empty-state icon="search_off" title="..." description="..."> tombol </x-ui::empty-state> --}}
@props(['icon', 'title', 'description' => null])
<x-ui::card {{ $attributes->class('flex flex-col items-center gap-3 px-6 py-16 text-center') }}>
    <span class="material-symbols-outlined text-3xl text-ui-muted">{{ $icon }}</span>
    <h3 class="text-base font-semibold text-ui-foreground">{{ $title }}</h3>
    @if($description)
        <p class="max-w-md text-ui-body text-ui-secondary">{{ $description }}</p>
    @endif
    {{ $slot }}
</x-ui::card>
