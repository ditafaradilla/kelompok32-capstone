{{-- <x-ui::button variant="primary|outline|ghost" size="md|sm" href="..."> --}}
@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'type' => 'button'])
@php
    $variants = [
        'primary' => 'neu-primary bg-ui-primary text-ui-on-primary hover:bg-ui-primary-hover',
        'outline' => 'neu text-ui-foreground hover:text-ui-primary',
        'ghost'   => 'text-ui-secondary hover:bg-ui-raised hover:text-ui-foreground',
    ];
    $sizes = ['md' => 'h-11 px-6', 'sm' => 'h-9 px-4'];
    $class = "inline-flex items-center justify-center gap-2 shrink-0 rounded-full text-ui-small font-semibold cursor-pointer transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary focus-visible:ring-offset-2 {$variants[$variant]} {$sizes[$size]}";
@endphp
@if($href)
    <a href="{{ $href }}" {{ $attributes->class($class) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($class) }}>{{ $slot }}</button>
@endif
