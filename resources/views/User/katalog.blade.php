@extends('User.layout')

@section('title', 'Katalog Pakaian Bayi Katun Organik - Baby Corner')

@section('content')
@php
    $activeSize = request('size') ?: 'Semua';
    $isFiltered = request()->filled('q')
        || (request()->filled('category') && request('category') !== 'Semua')
        || $activeSize !== 'Semua';
    $sizeUrl = fn ($size) => route('produk.index', array_merge(request()->except('size', 'page'), ['size' => $size]));
@endphp
<div class="w-full flex-1 bg-ui-background font-ui text-ui-foreground">
    <div class="mx-auto flex w-full max-w-[1280px] flex-col gap-6 px-4 pb-16 pt-2 lg:px-8">

        <nav aria-label="Breadcrumb" class="flex items-center gap-1 text-ui-meta text-ui-muted">
            <a href="{{ route('dashboard') }}" class="hover:text-ui-primary transition-colors">Beranda</a>
            <span class="material-symbols-outlined text-sm">chevron_right</span>
            <span class="text-ui-foreground">Katalog produk</span>
        </nav>

        <x-ui::page-header title="Katalog pakaian bayi" description="Pakaian bayi 100% katun organik bersertifikasi, aman untuk kulit sensitif">
            {{ $products->total() }} produk
        </x-ui::page-header>

        <form action="{{ route('produk.index') }}" method="GET" class="flex flex-col gap-4">
            <div class="flex flex-col gap-3 lg:flex-row lg:justify-between">
                <div class="w-full lg:w-96">
                    <x-ui::input name="q" icon="search" :value="request('q')" placeholder="Cari jumper, bedong, kaos" aria-label="Cari produk" />
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui::select name="category" label="Kategori" onchange="this.form.submit()" class="flex-1 sm:flex-none"
                        :options="['Semua' => 'Semua kategori'] + $categories->combine($categories)->all()"
                        :selected="request('category', 'Semua')" />
                    <x-ui::select name="sort" label="Urutkan" onchange="this.form.submit()" class="flex-1 sm:flex-none"
                        :options="['terbaru' => 'Terbaru', 'rating_tertinggi' => 'Rating tertinggi', 'harga_terendah' => 'Harga terendah', 'harga_tertinggi' => 'Harga tertinggi', 'terlama' => 'Terlama']"
                        :selected="request('sort', 'terbaru')" />
                    <x-ui::button type="submit">Cari</x-ui::button>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="mr-1 text-ui-small text-ui-muted">Ukuran</span>
                <x-ui::chip :href="$sizeUrl('Semua')" :active="$activeSize === 'Semua'">Semua</x-ui::chip>
                @foreach($sizeGuides as $guide)
                    <x-ui::chip :href="$sizeUrl($guide->ukuran)" :active="$activeSize === $guide->ukuran">{{ $guide->ukuran }}</x-ui::chip>
                @endforeach
                @if($isFiltered)
                    <x-ui::button variant="ghost" size="sm" :href="route('produk.index')" class="ml-auto">Reset filter</x-ui::button>
                @endif
            </div>
        </form>

        @if($products->count() > 0)
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4">
                @foreach($products as $product)
                    <x-ui::product-card :product="$product" />
                @endforeach
            </div>
            <div class="pt-2">{{ $products->links() }}</div>
        @else
            <x-ui::empty-state icon="search_off" title="Produk tidak ditemukan" description="Tidak ada pakaian bayi yang cocok. Coba kata kunci lain atau reset filter.">
                <x-ui::button :href="route('produk.index')">Lihat semua produk</x-ui::button>
            </x-ui::empty-state>
        @endif
    </div>
</div>
@endsection
