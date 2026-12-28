{{-- Bagian atas dashboard admin: panel kaca di atas kain 3D, angka stok, dan pintasan bergambar. --}}
@props(['pending' => 0, 'low' => 0, 'out' => 0, 'products' => 0, 'locations' => 0])
@php
    $angka = [
        ['Produk di katalog', $products, 'styler', route('admin.produk.index')],
        ['Titik stok usaha', $locations, 'warehouse', route('admin.lokasi.index')],
        ['Stok menipis', $low, 'warning', route('admin.produk.index')],
        ['Stok habis', $out, 'inventory', route('admin.produk.index')],
    ];
    $pintasan = [
        ['Produk dan Stok', 'rak.jpg', route('admin.produk.index'), 'Katalog, varian, dan harga'],
        ['Pesanan', 'kartu-pesanan.jpg', route('admin.pesanan.index'), 'Pengemasan dan pengiriman'],
        ['Stok Usaha', 'kartu-lokasi.jpg', route('admin.lokasi.index'), 'Stok untuk event dan pasar'],
        ['Pengadaan Barang', 'kartu-pemasok.jpg', route('admin.pemesanan.index'), 'Pesan ulang barang'],
        ['Pembukuan', 'kartu-pembukuan.jpg', route('admin.keuangan.index'), 'Pemasukan dan pengeluaran'],
        ['Forecasting', 'kartu-forecasting.jpg', route('admin.bi.forecast'), 'Perkiraan penjualan dan stok'],
    ];
@endphp
<div class="relative grid grid-cols-1 items-center gap-6 lg:grid-cols-12">
    <div class="glass relative z-10 space-y-5 rounded-ui-lg p-6 lg:col-span-6 lg:col-start-1 lg:row-start-1 lg:p-8">
        <p data-hero class="text-ui-small font-semibold text-ui-primary">{{ now()->locale('id')->translatedFormat('l, j F Y') }}</p>
        <h1 data-hero class="text-3xl font-semibold leading-tight sm:text-4xl">Ringkasan toko</h1>
        <p data-hero class="text-ui-body text-ui-secondary">
            {{ $pending > 0 ? $pending . ' pesanan menunggu ditangani' : 'Tidak ada pesanan yang menunggu' }},
            {{ $low + $out > 0 ? ($low + $out) . ' produk perlu diisi ulang' : 'dan stok semua produk aman' }}
        </p>
        <div data-hero class="flex flex-wrap gap-3">
            <x-ui::button :href="route('admin.pesanan.index')">Proses pesanan</x-ui::button>
            <x-ui::button variant="outline" :href="route('admin.produk.create')">Tambah produk</x-ui::button>
        </div>
    </div>
    <x-ui::cloth-stage still="rak.jpg" alt="Pakaian bayi di gantungan" class="h-56 lg:col-span-8 lg:col-start-5 lg:row-start-1 lg:h-96" />
</div>

<div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
    @foreach($angka as [$label, $nilai, $ikon, $url])
        <a href="{{ $url }}" data-tilt class="neu block rounded-ui-lg p-5">
            <span class="neu-in mb-4 flex h-11 w-11 items-center justify-center rounded-full text-ui-primary"><span class="material-symbols-outlined text-[22px]">{{ $ikon }}</span></span>
            <span data-count="{{ $nilai }}" class="font-display block text-4xl font-semibold tabular-nums text-ui-foreground">{{ $nilai }}</span>
            <span class="text-ui-small text-ui-secondary">{{ $label }}</span>
        </a>
    @endforeach
</div>

<section class="space-y-4">
    <x-ui::stitch />
    <h2 class="text-2xl font-semibold">Kelola toko</h2>
    <div data-cards class="grid grid-cols-2 gap-4 xl:grid-cols-3">
        @foreach($pintasan as [$judul, $foto, $url, $isi])
            <a href="{{ $url }}" data-tilt class="relative block aspect-[4/3] overflow-hidden rounded-ui-lg">
                <img src="{{ asset('images/contoh/' . $foto) }}" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-cover">
                <span class="absolute inset-x-2 bottom-2 block rounded-ui border border-white/25 bg-black/45 p-3 text-white backdrop-blur-md">
                    <span class="font-display block text-base font-semibold sm:text-lg">{{ $judul }}</span>
                    <span class="hidden text-ui-meta text-white/80 sm:block">{{ $isi }}</span>
                </span>
            </a>
        @endforeach
    </div>
</section>
