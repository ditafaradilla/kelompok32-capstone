{{-- Bagian atas dashboard admin: sapaan singkat, tombol utama, dan empat angka yang perlu ditindak. --}}
@props(['pending' => 0, 'low' => 0, 'out' => 0, 'products' => 0])
@php
    // [label, angka, ikon, tujuan, warna ikon, id angka]
    $angka = [
        ['Pesanan perlu diproses', $pending, 'receipt_long', route('admin.pesanan.index'), $pending > 0 ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700', 'dashboard-pending-orders-kpi'],
        ['Produk di katalog', $products, 'styler', route('admin.produk.index'), 'bg-blue-100 text-blue-800', null],
        ['Stok menipis', $low, 'warning', route('admin.produk.index'), $low > 0 ? 'bg-amber-100 text-amber-800' : 'bg-green-100 text-green-700', null],
        ['Stok habis', $out, 'inventory', route('admin.produk.index'), $out > 0 ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700', null],
    ];
@endphp
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <p class="text-ui-small font-semibold text-ui-primary">{{ now()->locale('id')->translatedFormat('l, j F Y') }}</p>
        <h1 class="text-2xl font-semibold sm:text-3xl">Ringkasan toko</h1>
        <p class="text-ui-small text-ui-secondary">
            {{ $pending > 0 ? $pending . ' pesanan menunggu ditangani' : 'Tidak ada pesanan yang menunggu' }},
            {{ $low + $out > 0 ? ($low + $out) . ' produk perlu diisi ulang' : 'dan stok semua produk aman' }}
        </p>
    </div>
    <div class="flex flex-wrap gap-2">
        <x-ui::button :href="route('admin.pesanan.index')">Proses pesanan</x-ui::button>
        <x-ui::button variant="outline" :href="route('admin.keuangan.create')">Catat transaksi</x-ui::button>
    </div>
</div>

<div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
    @foreach($angka as [$label, $nilai, $ikon, $url, $warna, $id])
        <a href="{{ $url }}" class="flex items-center gap-3 rounded-xl border border-surface-container bg-surface-container-lowest p-4 transition-shadow hover:shadow-md">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $warna }}"><span class="material-symbols-outlined text-[22px]">{{ $ikon }}</span></span>
            <span class="min-w-0">
                <span @if($id) id="{{ $id }}" @endif class="block text-2xl font-semibold leading-tight tabular-nums text-ui-foreground">{{ $nilai }}</span>
                <span class="block text-ui-meta text-ui-secondary">{{ $label }}</span>
            </span>
        </a>
    @endforeach
</div>
