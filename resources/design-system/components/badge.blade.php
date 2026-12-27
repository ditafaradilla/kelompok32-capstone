{{-- <x-ui::badge variant="neutral|destructive"> --}}
@props(['variant' => 'neutral'])
@php
    $variants = [
        'neutral'     => 'bg-ui-raised text-ui-secondary',
        'destructive' => 'bg-ui-destructive text-white',
    ];
@endphp
<span {{ $attributes->class("inline-flex items-center rounded-ui-sm px-2 py-0.5 text-ui-meta font-medium {$variants[$variant]}") }}>{{ $slot }}</span>
