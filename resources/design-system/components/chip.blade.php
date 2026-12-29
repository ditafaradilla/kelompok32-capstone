{{-- Pilihan filter. <x-ui::chip :href="..." :active="true">0-3 bln</x-ui::chip> --}}
@props(['href', 'active' => false])
<a href="{{ $href }}" @if($active) aria-current="true" @endif {{ $attributes->class(['inline-flex items-center h-9 px-3 rounded-ui border text-ui-small transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary', 'neu-primary bg-ui-primary border-ui-primary text-ui-on-primary font-semibold' => $active, 'neu text-ui-foreground hover:text-ui-primary' => ! $active]) }}>{{ $slot }}</a>
