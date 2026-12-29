@extends('Admin.layout')

@section('title', 'Katalog dan Ulasan')
@section('page-title', 'Katalog dan Ulasan')
@section('page-subtitle', 'Lihat produk seperti di toko dan balas ulasan pelanggan')

@section('content')
<div class="flex w-full flex-col gap-6">
    <form method="GET" action="{{ route('admin.katalog.index') }}" class="flex flex-wrap items-center gap-3 rounded-2xl border border-surface-container bg-surface-container-lowest p-5">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama produk..." class="h-10 w-full rounded-xl border-none bg-surface-container-low px-3 text-xs outline-none sm:w-72">
        <select name="category" onchange="this.form.submit()" class="h-10 rounded-xl border-none bg-surface-container-low px-3 text-xs outline-none">
            <option value="">Semua Kategori</option>
            @foreach(\App\Models\Product::CATEGORIES as $cat)
                <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>
            @endforeach
        </select>
        <button type="submit" class="h-10 cursor-pointer rounded-xl bg-primary px-5 text-xs font-semibold text-on-primary">Cari</button>
    </form>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @forelse($products as $product)
            <a href="{{ route('admin.katalog.show', $product) }}" class="flex flex-col overflow-hidden rounded-2xl border border-surface-container bg-surface-container-lowest transition-shadow hover:shadow-md">
                <div class="flex aspect-square items-center justify-center bg-surface-container-low">
                    @if($product->photo)
                        <img src="{{ asset('storage/' . $product->photo) }}" alt="{{ $product->name }}" class="h-full w-full object-cover">
                    @else
                        <span class="material-symbols-outlined text-5xl text-outline">styler</span>
                    @endif
                </div>
                <div class="space-y-1 p-4 text-xs">
                    <div class="text-[11px] text-outline">{{ $product->category }}@unless(in_array($product->category, \App\Models\Product::CATEGORIES)) • tidak tampil di toko @endunless</div>
                    <div class="text-sm font-bold text-on-surface">{{ $product->name }}</div>
                    <div class="font-bold text-primary">{{ rupiah($product->price) }}</div>
                    <div class="text-on-surface-variant">
                        <span class="text-amber-500">★</span>
                        {{ number_format((float) $product->reviews_avg_rating, 1) }} • {{ $product->reviews_count }} ulasan
                    </div>
                    @if($product->belum_dibalas_count > 0)
                        <span class="inline-block rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-bold text-amber-800">{{ $product->belum_dibalas_count }} belum dibalas</span>
                    @endif
                </div>
            </a>
        @empty
            <p class="col-span-full py-12 text-center text-xs text-outline">Tidak ada produk ditemukan.</p>
        @endforelse
    </div>

    {{ $products->links() }}
</div>
@endsection
