{{-- <x-ui::product-photo :product="$product" class="..." />. Foto asli, atau foto contoh bila kosong. --}}
@props(['product'])
@php
    if ($product->photo) {
        $src = asset('storage/' . $product->photo);
    } else {
        $photos = require resource_path('design-system/photos.php');
        $key = collect(array_keys($photos))->first(fn ($k) => $k !== '*' && str_contains(strtolower($product->name), $k));
        $src = asset('images/contoh/' . $photos[$key ?? '*']);
    }
@endphp
<img src="{{ $src }}" alt="{{ $product->name }}" {{ $attributes->class('h-full w-full object-cover') }}>
