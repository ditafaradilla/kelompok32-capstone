@extends('Admin.layout')

@section('title', 'Stok Usaha')
@section('page-title', 'Stok Usaha & Penjualan')
@section('page-subtitle', 'Usaha pakaian bayi tanpa toko fisik tetap, cabang, gudang, atau karyawan')

@section('content')
<div class="flex flex-col w-full gap-6">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-3 bg-surface-container-lowest rounded-2xl border border-surface-container p-6">
            <div class="text-sm font-bold text-on-surface">Catatan Stok</div>
            <p class="text-xs text-on-surface-variant mt-2">
                Kelola dua stok usaha: Stok Cadangan dan Stok Website.
            </p>
            @if($locations->isNotEmpty())
                <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($locations as $location)
                        <a href="{{ route('admin.lokasi.index', ['location_id' => $location->id]) }}"
                           class="rounded-xl p-3 border transition-all {{ $selectedLocation && $selectedLocation->id === $location->id ? 'bg-primary/10 border-primary' : 'bg-surface-container-low border-surface-container hover:border-primary/50' }}">
                            <div class="text-xs font-bold text-on-surface">{{ $location->name }}</div>
                            <div class="text-xs text-on-surface-variant mt-1">Total: {{ $location->stocks->sum('quantity') }} pcs</div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    @if($selectedLocation)
    <div class="bg-surface-container-lowest rounded-2xl border border-surface-container p-6">
        <div class="pb-4 border-b border-surface-container">
            <h3 class="text-sm font-bold text-on-surface">Kelola {{ $selectedLocation->name }}</h3>
            <p class="text-xs text-on-surface-variant mt-1">Perbarui jumlah stok untuk lokasi {{ $selectedLocation->name }}.</p>
        </div>
        <form action="{{ route('admin.lokasi.updateStock') }}" method="POST" class="mt-5">
            @csrf
            <input type="hidden" name="location_id" value="{{ $selectedLocation->id }}">
            @php $stocks = $selectedLocation->stocks->pluck('quantity', 'product_variant_id')->toArray(); @endphp
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="bg-surface-container-low text-outline border-b border-surface-container">
                            <th class="py-3 px-4">Produk &amp; Varian</th>
                            <th class="py-3 px-4">Kategori</th>
                            <th class="py-3 px-4 text-right">Minimum</th>
                            <th class="py-3 px-4 text-right">Jumlah Stok (pcs)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-container-low">
                        @forelse($allVariants as $variant)
                            <tr>
                                <td class="py-3 px-4">
                                    <div class="font-bold text-on-surface">{{ $variant->nama_lengkap }}</div>
                                    <div class="text-[11px] text-outline">{{ $variant->sku ?? '-' }}</div>
                                </td>
                                <td class="py-3 px-4">{{ $variant->product->category ?? 'Pakaian' }}</td>
                                <td class="py-3 px-4 text-right">{{ $variant->product->min_stock ?? 5 }} pcs</td>
                                <td class="py-3 px-4 text-right">
                                    <input type="number" name="stocks[{{ $variant->id }}]" value="{{ $stocks[$variant->id] ?? 0 }}" min="0"
                                        class="w-24 h-9 px-3 text-xs bg-surface-container-low rounded-lg border border-surface-container text-right font-bold">
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-outline italic">Belum ada varian produk di sistem</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="flex justify-end pt-5">
                <button type="submit" class="px-5 h-10 rounded-xl bg-primary text-on-primary text-xs font-semibold">Simpan Stok</button>
            </div>
        </form>
    </div>
    @else
        <div class="rounded-2xl border border-surface-container bg-surface-container-lowest p-8 text-center text-on-surface-variant">
            Titik stok usaha belum tersedia. Jalankan seeder atau tambahkan satu lokasi bertipe toko dari basis data.
        </div>
    @endif
</div>
@endsection
