@extends('Admin.layout')

@section('title', $product->name)
@section('page-title', 'Detail Produk')
@section('page-subtitle', $product->name)

@section('content')
<div class="flex w-full flex-col gap-6">
    <a href="{{ route('admin.katalog.index') }}" class="text-xs font-semibold text-primary hover:underline">&larr; Kembali ke katalog</a>

    <div class="grid grid-cols-1 gap-6 rounded-2xl border border-surface-container bg-surface-container-lowest p-5 lg:grid-cols-3">
        <div class="flex aspect-square items-center justify-center overflow-hidden rounded-xl bg-surface-container-low">
            @if($product->photo)
                <img src="{{ asset('storage/' . $product->photo) }}" alt="{{ $product->name }}" class="h-full w-full object-cover">
            @else
                <span class="material-symbols-outlined text-6xl text-outline">styler</span>
            @endif
        </div>
        <div class="space-y-3 text-xs lg:col-span-2">
            <div class="text-outline">{{ $product->category }} • SKU {{ $product->sku }}</div>
            <h2 class="text-xl font-bold text-on-surface">{{ $product->name }}</h2>
            <div class="text-2xl font-bold text-primary">{{ rupiah($product->price) }}</div>
            <p class="leading-relaxed text-on-surface-variant">{{ $product->description ?: '-' }}</p>
            <p><span class="text-outline">Bahan:</span> {{ $product->bahan ?: '-' }}</p>
            <div class="flex flex-wrap gap-2">
                @foreach($product->variants as $v)
                    <span class="rounded-lg bg-surface-container px-2.5 py-1">{{ $v->variant_label }} • {{ $v->stocks->sum('quantity') }} pcs</span>
                @endforeach
            </div>
            <a href="{{ route('admin.produk.edit', $product->id) }}" class="inline-flex rounded-xl bg-primary px-4 py-2 font-semibold text-on-primary">Edit Produk</a>
        </div>
    </div>

    <div class="space-y-4 rounded-2xl border border-surface-container bg-surface-container-lowest p-5">
        <h3 class="text-sm font-bold text-on-surface">
            Ulasan Pelanggan ({{ $reviews->count() }})
            @if($reviews->isNotEmpty())
                <span class="font-normal text-on-surface-variant">• rata-rata <span class="text-amber-500">★</span> {{ number_format($reviews->avg('rating'), 1) }}</span>
            @endif
        </h3>

        @if($errors->any())
            <p class="rounded-xl bg-error-container px-3 py-2 text-xs text-on-error-container">{{ $errors->first() }}</p>
        @endif

        @forelse($reviews as $review)
            <div class="space-y-2 border-t border-surface-container pt-4 text-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="font-bold text-on-surface">{{ $review->user?->name ?? 'Pelanggan' }}</span>
                        <span class="text-outline">• {{ $review->created_at->translatedFormat('d M Y') }}@if($review->orderItem?->varian_label) • {{ $review->orderItem->varian_label }}@endif</span>
                    </div>
                    <span class="text-amber-500" aria-label="{{ $review->rating }} dari 5">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                </div>
                <p class="whitespace-pre-line text-on-surface-variant">{{ $review->ulasan ?: '(Tanpa komentar)' }}</p>

                <form method="POST" action="{{ route('admin.ulasan.balas', $review) }}" class="space-y-2">
                    @csrf
                    @method('PUT')
                    <label for="balasan-{{ $review->id }}" class="block font-semibold text-on-surface">Balasan toko</label>
                    <textarea id="balasan-{{ $review->id }}" name="balasan" rows="2" maxlength="1000" required placeholder="Tulis balasan untuk pelanggan..." class="w-full rounded-xl border border-surface-container bg-surface-container-low px-3 py-2 outline-none">{{ $review->balasan }}</textarea>
                    <button type="submit" class="cursor-pointer rounded-xl bg-primary px-4 py-2 font-semibold text-on-primary">{{ $review->balasan ? 'Perbarui Balasan' : 'Kirim Balasan' }}</button>
                </form>
            </div>
        @empty
            <p class="py-6 text-center text-xs text-outline">Belum ada ulasan untuk produk ini.</p>
        @endforelse
    </div>
</div>
@endsection
