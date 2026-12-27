{{-- <x-ui::product-card :product="$product" />. Garis putus-putus = jahitan, ciri khas Baby Corner. --}}
@props(['product'])
@php
    $isStokHabis = $product->variants->sum(fn ($v) => $v->stokTersedia()) <= 0;
    $sizes = $product->variants->pluck('ukuran')->filter()->unique();
    $rating = $product->reviews_avg_rating ?? $product->reviews->avg('rating');
    $reviewCount = $product->reviews_count ?? $product->reviews->count();
@endphp
<a href="{{ route('produk.show', $product->id) }}" {{ $attributes->class('group flex flex-col overflow-hidden rounded-ui-lg border border-ui-border bg-ui-card transition-colors hover:border-ui-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary focus-visible:ring-offset-2') }}>
    <div class="relative aspect-square bg-ui-raised">
        <x-ui::product-photo :product="$product" loading="lazy" />
        @if($isStokHabis)
            <div class="absolute inset-0 flex items-center justify-center bg-white/70">
                <x-ui::badge variant="destructive">Stok habis</x-ui::badge>
            </div>
        @endif
    </div>

    <div class="flex flex-1 flex-col gap-2 p-3 sm:p-4">
        <p class="text-ui-meta text-ui-muted">{{ $product->category }}</p>
        <h3 class="line-clamp-2 text-ui-body font-semibold text-ui-foreground">{{ $product->name }}</h3>

        <div class="flex items-center gap-1 text-ui-meta text-ui-muted tabular-nums">
            @if($reviewCount > 0)
                <span class="material-symbols-outlined text-sm text-ui-rating" style="font-variation-settings: 'FILL' 1;">star</span>
                <span class="font-semibold text-ui-foreground">{{ number_format($rating, 1) }}</span>
                <span>({{ $reviewCount }})</span>
            @else
                <span>Belum ada ulasan</span>
            @endif
        </div>

        <div class="flex flex-wrap gap-1">
            @foreach($sizes as $size)
                <x-ui::badge>{{ $size }}</x-ui::badge>
            @endforeach
        </div>

        <div class="mt-auto border-t border-dashed border-ui-border pt-3">
            <p class="text-ui-meta text-ui-muted">Mulai dari</p>
            <p class="text-base font-semibold text-ui-foreground tabular-nums">{{ rupiah($product->price) }}</p>
        </div>
    </div>
</a>
