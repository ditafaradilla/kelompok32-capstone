{{-- <x-ui::input name="q" icon="search" placeholder="..." /> --}}
@props(['icon' => null, 'type' => 'text'])
<div class="relative w-full">
    @if($icon)
        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-lg text-ui-muted pointer-events-none">{{ $icon }}</span>
    @endif
    <input type="{{ $type }}" {{ $attributes->class(['w-full h-11 neu-in rounded-full border border-ui-border pr-4 text-ui-body text-ui-foreground placeholder:text-ui-muted focus:outline-none focus:ring-2 focus:ring-ui-primary', 'pl-10' => $icon, 'pl-3' => ! $icon]) }}>
</div>
