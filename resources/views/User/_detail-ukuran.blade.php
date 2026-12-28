{{-- Detail produk untuk ukuran yang sedang dipilih (tanpa saran ukuran). Dipakai di dalam x-data variantSelector. --}}
@foreach($product->variants->pluck('ukuran')->filter()->unique() as $ukuran)
    @php $panduan = $sizeGuides->firstWhere('ukuran', $ukuran); @endphp
    <div x-show="selectedSize === @js($ukuran)" x-cloak class="p-4 rounded-2xl bg-surface-container-low border border-surface-container text-[11px] space-y-1.5">
        <div class="text-xs font-bold text-on-surface">Detail Produk ({{ $ukuran }})</div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 text-on-surface-variant">
            <div>
                <span class="text-outline">Bahan:</span>
                <strong class="text-on-surface">{{ $product->bahan ?: '-' }}</strong>
            </div>
            <div class="flex items-center gap-3">
                <span><span class="text-outline">Panjang:</span> <strong class="text-on-surface">{{ $panduan?->panjang_cm ? $panduan->panjang_cm . ' cm' : '-' }}</strong></span>
                <span><span class="text-outline">Lebar:</span> <strong class="text-on-surface">{{ $panduan?->lebar_cm ? $panduan->lebar_cm . ' cm' : '-' }}</strong></span>
            </div>
        </div>
        <div class="text-on-surface-variant">
            <span class="text-outline">Keterangan bahan:</span> {{ $product->deskripsi_bahan ?: '-' }}
        </div>
    </div>
@endforeach
