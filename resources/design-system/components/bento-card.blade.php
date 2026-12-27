{{-- Kartu bento. Dengan image: foto penuh dan teks di atasnya. Tanpa image: kartu teks. --}}
@props(['title', 'image' => null])
@if($image)
    <div {{ $attributes->class('relative min-h-[240px] overflow-hidden rounded-ui-lg') }} data-reveal>
        <img src="{{ asset('images/contoh/' . $image) }}" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-cover">
        <div class="absolute inset-x-0 bottom-0 bg-black/60 p-4 text-white sm:p-5">
            <h3 class="text-base font-semibold">{{ $title }}</h3>
            <div class="text-ui-small">{{ $slot }}</div>
        </div>
    </div>
@else
    <x-ui::card {{ $attributes->class('flex min-h-[240px] flex-col justify-end gap-2 p-5 sm:p-6') }} data-reveal>
        <h3 class="text-xl font-semibold text-ui-foreground">{{ $title }}</h3>
        <div class="text-ui-body text-ui-secondary">{{ $slot }}</div>
    </x-ui::card>
@endif
