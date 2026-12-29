
{{--
    SIDEBAR ADMIN BERSAMA

    Dashboard dan Analisis Bazar ditampilkan dalam satu halaman Beranda Admin.
    Pembukuan dan Laporan Keuangan berada di grup Laporan Penjualan.
    Forecasting Penjualan dan Kebutuhan Stok memiliki menu tersendiri.
--}}

@php
    $inLaporan = request()->routeIs('admin.keuangan.*', 'admin.bi.bazar');
    $inForecast = request()->routeIs('admin.bi.forecast');

    $item = 'flex items-center gap-3 rounded-full px-4 py-2.5 text-[13px] font-semibold transition-colors';
    $sub  = 'flex items-center rounded-full px-4 py-2 text-[13px] transition-colors';
    $cls  = fn (bool $aktif) => $aktif ? 'bg-white/15 text-white' : 'text-white/70 hover:bg-white/10 hover:text-white';

    // [label, ikon, route, pola aktif, data-path]
    $menu = [
        'Toko' => [
            ['Dashboard', 'dashboard', 'admin.dashboard', 'admin.dashboard', 'dashboard'],
            ['Kelola Produk dan Stok', 'styler', 'admin.produk.index', 'admin.produk.*', 'kelola-produk'],
            ['Katalog dan Ulasan', 'reviews', 'admin.katalog.index', 'admin.katalog.*', 'katalog-ulasan'],
            ['Stok Usaha dan Penjualan', 'warehouse', 'admin.lokasi.index', 'admin.lokasi.*', 'lokasi-stok'],
            ['Pengadaan Barang', 'local_shipping', 'admin.pemesanan.index', 'admin.pemesanan.*', 'pemesanan-pemasok'],
            ['Penerimaan Barang', 'inventory_2', 'admin.penerimaan.index', 'admin.penerimaan.*', 'penerimaan-barang'],
            ['Pesanan', 'receipt_long', 'admin.pesanan.index', 'admin.pesanan.*', 'pesanan'],
        ],
    ];
@endphp

<div x-data="{ buka: false }" @keydown.escape.window="buka = false">
    <button type="button" @click="buka = !buka" :aria-expanded="buka" aria-label="Buka menu admin"
            class="fixed left-4 top-5 z-[60] flex h-10 w-10 cursor-pointer items-center justify-center rounded-full bg-[#1c1e22] text-white lg:hidden">
        <span class="material-symbols-outlined text-[20px]" x-text="buka ? 'close' : 'menu'">menu</span>
    </button>
    <div x-show="buka" x-cloak @click="buka = false" class="fixed inset-0 z-40 bg-black/30 lg:hidden"></div>

    <aside :class="buka ? '!translate-x-0' : ''" class="admin-side fixed bottom-0 left-0 top-0 z-50 flex w-72 -translate-x-full flex-col justify-between overflow-y-auto transition-transform duration-300 lg:translate-x-0">
        <div>
            <div class="flex h-20 items-center gap-3 px-6 max-lg:pl-16">
                <span class="font-display text-xl font-semibold text-white">Baby Corner</span>
                <span class="text-[11px] text-white/55">Admin</span>
            </div>

            <nav class="space-y-1 px-3 pb-4" aria-label="Menu admin">
                <p class="px-4 pb-2 pt-2 text-[11px] text-white/45">Toko</p>
                @foreach($menu['Toko'] as [$label, $ikon, $route, $pola, $path])
                    <a class="{{ $item }} {{ $cls(request()->routeIs($pola)) }}" data-path="{{ $path }}" href="{{ route($route) }}">
                        <span class="material-symbols-outlined text-[20px]">{{ $ikon }}</span>
                        <span class="flex-1">{{ $label }}</span>
                        @if($path === 'pesanan')
                            <span id="sidebar-pesanan-badge"
                                  class="{{ ($pendingOrdersCount ?? 0) > 0 ? 'inline-flex' : 'hidden' }} h-5 min-w-[20px] items-center justify-center rounded-full bg-[#f6f5f3] px-1.5 text-[11px] font-bold leading-none text-[#1c1e22]">{{ ($pendingOrdersCount ?? 0) > 0 ? $pendingOrdersCount : '' }}</span>
                        @endif
                    </a>
                @endforeach

                <p class="px-4 pb-2 pt-6 text-[11px] text-white/45">Laporan</p>
                <details class="group" @if ($inLaporan) open @endif>
                    <summary class="{{ $item }} cursor-pointer list-none {{ $cls($inLaporan) }}" data-path="laporan-penjualan">
                        <span class="material-symbols-outlined text-[20px]">analytics</span>
                        <span class="flex-1">Laporan Penjualan</span>
                        <span class="material-symbols-outlined text-[18px] transition-transform group-open:rotate-180">expand_more</span>
                    </summary>
                    <div class="ml-6 mt-1 space-y-1 border-l border-white/15 pl-3">
                        <a class="{{ $sub }} {{ $cls(request()->routeIs('admin.keuangan.index', 'admin.keuangan.create', 'admin.keuangan.edit')) }}" href="{{ route('admin.keuangan.index') }}">Pembukuan Keuangan</a>
                        <a class="{{ $sub }} {{ $cls(request()->routeIs('admin.keuangan.laporan')) }}" href="{{ route('admin.keuangan.laporan') }}">Laporan Keuangan</a>
                    </div>
                </details>
                <a class="{{ $item }} {{ $cls($inForecast) }}" data-path="forecasting-stok" href="{{ route('admin.bi.forecast') }}">
                    <span class="material-symbols-outlined text-[20px]">query_stats</span>
                    <span>Forecasting dan Stok</span>
                </a>
            </nav>
        </div>

        <div class="p-3">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-full border border-white/20 px-4 py-2.5 text-[13px] font-semibold text-white transition-colors hover:bg-white/10">
                    <span class="material-symbols-outlined text-[18px]">logout</span>
                    <span>Keluar Admin</span>
                </button>
            </form>
        </div>
    </aside>
</div>

<style>
    [x-cloak] { display: none !important; }
    .admin-side { background: #1c1e22; }
</style>
