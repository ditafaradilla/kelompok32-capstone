@extends('Admin.layout')

@section('title', 'Kelola Produk dan Stok')
@section('page-title', 'Kelola Produk dan Pemisahan Stok Toko')
@section('page-subtitle', 'Katalog busana bayi, stok cadangan, stok website, dan status ketersediaan')

@section('content')
<div class="flex flex-col w-full gap-6">

    <div class="bg-surface-container-lowest p-4 rounded-2xl border border-surface-container">
        <div class="text-sm font-bold text-on-surface">Aturan Peringatan Stok Menipis</div>
        <p class="text-xs text-on-surface-variant mt-1">
            Status menipis jika stok mencapai batas minimum produk atau stok berada 50% di bawah rata-rata stok seluruh produk.
            Rata-rata stok saat ini <strong>{{ number_format($averageStock, 1, ',', '.') }} pcs</strong>;
            ambang aturan otomatis <strong>{{ $lowStockRuleThreshold }} pcs</strong>.
        </p>
    </div>

    <!-- ACTION HEADER dan FILTER -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-surface-container-lowest p-5 rounded-2xl border border-surface-container shadow-xs">
        <!-- Search dan Filter Form -->
        <form method="GET" action="{{ route('admin.produk.index') }}" class="flex flex-wrap items-center gap-3 flex-1">
            <div class="relative w-full sm:w-72">
                <span class="material-symbols-outlined absolute left-3 top-2.5 text-outline text-[18px]">search</span>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama produk, SKU..." class="w-full h-10 pl-9 pr-3 text-xs bg-surface-container-low rounded-xl border-none focus:ring-2 focus:ring-primary/30 outline-none text-on-surface" />
            </div>

            <select name="category" onchange="this.form.submit()" class="h-10 px-3 text-xs bg-surface-container-low rounded-xl border-none focus:ring-2 focus:ring-primary/30 outline-none text-on-surface">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat }}" {{ request('category') == $cat ? 'selected' : '' }}>{{ $cat }}</option>
                @endforeach
            </select>

            @if(request('search') || request('category'))
                <a href="{{ route('admin.produk.index') }}" class="text-xs text-outline hover:text-error">Reset Filter</a>
            @endif
        </form>

        <!-- Tombol Tambah Produk (Sesuai Diagram 1) -->
        <a href="{{ route('admin.produk.create') }}" class="px-5 h-10 rounded-xl bg-primary text-on-primary text-xs font-semibold hover:bg-surface-tint transition-all flex items-center justify-center gap-2 shadow-xs shrink-0">
            <span class="material-symbols-outlined text-[18px]">add_circle</span>
            <span>Tambah Produk Baru</span>
        </a>
    </div>

    <!-- TABEL DAFTAR PRODUK dan PEMISAHAN STOK -->
    <div class="bg-surface-container-lowest rounded-2xl border border-surface-container shadow-xs overflow-hidden">
        <div class="p-5 border-b border-surface-container flex items-center justify-between">
            <div class="space-y-0.5">
                <h3 class="text-sm font-bold text-on-surface">Daftar Produk dan Stok Usaha</h3>
                <p class="text-xs text-on-surface-variant">Stok dibagi menjadi stok cadangan dan stok website</p>
            </div>
            <span class="text-xs text-outline">Total: <strong>{{ $products->total() }}</strong> Produk</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="bg-surface-container-low/60 text-outline font-semibold border-b border-surface-container">
                        <th class="py-3 px-3">Produk</th>
                        <th class="py-3 px-3">Kategori</th>
                        <th class="py-3 px-3">Harga Jual</th>
                        <!-- Kolom Pemisahan Stok per Lokasi (Fitur 8 dan 9) -->
                        <th class="py-3 px-3">Rincian Stok Usaha</th>
                        <th class="py-3 px-3 text-center">Total Stok</th>
                        <th class="py-3 px-3 text-center">Status</th>
                        <th class="py-3 px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-container-low">
                    @forelse($products as $product)
                    <tr class="hover:bg-surface-container-low/40 transition-colors">
                        <!-- Info Produk -->
                        <td class="py-3 px-3">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-xl bg-surface-container-low flex items-center justify-center overflow-hidden shrink-0 border border-surface-container">
                                    @if($product->photo)
                                        <img src="{{ asset('storage/' . $product->photo) }}" alt="{{ $product->name }}" class="w-full h-full object-cover" />
                                    @else
                                        <span class="material-symbols-outlined text-outline text-xl">styler</span>
                                    @endif
                                </div>
                                <div class="space-y-0.5">
                                    <div class="font-bold text-on-surface text-[13px]">{{ $product->name }}</div>
                                    <div class="text-[11px] text-outline font-mono">SKU: {{ $product->sku }}</div>
                                </div>
                            </div>
                        </td>

                        <!-- Kategori dan Varian -->
                        <td class="py-3 px-3">
                            <div class="space-y-1">
                                <span class="px-2 py-0.5 rounded-md bg-surface-container text-on-surface text-[10px] font-semibold">{{ $product->category }}</span>
                                <div class="text-[11px] text-on-surface-variant mt-1">
                                    {{ $product->variants->count() }} varian{{ $product->variants->isNotEmpty() ? ': ' . $product->variants->pluck('ukuran')->filter()->unique()->implode(', ') : '' }}
                                </div>
                            </div>
                        </td>

                        <!-- Harga -->
                        <td class="py-3 px-3">
                            <div class="font-bold text-on-surface">{{ rupiah($product->price) }}</div>
                            <div class="text-[10px] text-outline">Modal: {{ rupiah($product->cost_price) }}</div>
                        </td>

                        <!-- Pemisahan Stok Toko vs Gudang (Fitur 8) -->
                        <td class="py-3 px-3">
                            <div class="flex flex-col gap-1 max-w-xs">
                                @php
                                    $stocksByLoc = [
                                        'Stok Cadangan' => ['code' => 'CAD-01', 'qty' => 0],
                                        'Stok Website' => ['code' => 'WEB-01', 'qty' => 0],
                                    ];
                                    foreach($product->variants as $v) {
                                        foreach($v->stocks as $s) {
                                            $locCode = $s->location->code ?? null;
                                            if ($locCode === 'CAD-01') {
                                                $stocksByLoc['Stok Cadangan']['qty'] += $s->quantity;
                                            } elseif ($locCode === 'WEB-01' || $locCode === 'TKO-01') {
                                                $stocksByLoc['Stok Website']['qty'] += $s->quantity;
                                            }
                                        }
                                    }
                                @endphp
                                @foreach($stocksByLoc as $locName => $info)
                                    <div title="{{ $locName }}" class="flex items-center justify-between gap-3 whitespace-nowrap text-[11px] px-2 py-0.5 rounded bg-surface-container-low">
                                        <span class="text-on-surface-variant flex items-center gap-1">
                                            <span class="material-symbols-outlined text-xs text-outline">{{ $info['code'] === 'CAD-01' ? 'inventory_2' : 'storefront' }}</span>
                                            {{ $locName }}
                                        </span>
                                        <span class="font-bold text-on-surface">{{ $info['qty'] }} pcs</span>
                                    </div>
                                @endforeach
                            </div>
                        </td>

                        <!-- Total Stok -->
                        <td class="py-3 px-3 text-center">
                            <span class="text-sm font-bold {{ $product->is_out_of_stock ? 'text-red-600' : ($product->is_low_stock ? 'text-amber-600' : 'text-on-surface') }}">
                                {{ $product->total_stock }}
                            </span>
                            <div class="text-[10px] text-outline">Min: {{ $product->min_stock }}</div>
                        </td>

                        <!-- Status Badge (Fitur 11 Peringatan Stok) -->
                        <td class="py-3 px-3 text-center">
                            @php
                                $lowByRule = $product->total_stock > 0
                                    && ($product->total_stock <= $product->min_stock
                                        || $product->total_stock <= $lowStockRuleThreshold);
                            @endphp
                            @if($product->is_out_of_stock)
                                <span class="px-2.5 py-1 rounded-full bg-red-100 text-red-700 font-bold text-[10px]">Stok Habis</span>
                            @elseif($lowByRule)
                                <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 font-bold text-[10px]">Stok Menipis</span>
                            @else
                                <span class="px-2.5 py-1 rounded-full bg-green-100 text-green-800 font-semibold text-[10px]">Aman</span>
                            @endif
                        </td>

                        <!-- Aksi (Edit dan Hapus dengan Konfirmasi Sesuai Diagram 1) -->
                        <td class="py-3 px-3 text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                <a href="{{ route('admin.produk.edit', $product->id) }}" class="w-8 h-8 rounded-lg bg-surface-container text-primary flex items-center justify-center hover:bg-primary hover:text-on-primary transition-all shadow-xs" title="Edit Produk">
                                    <span class="material-symbols-outlined text-[16px]">edit</span>
                                </a>

                                <form action="{{ route('admin.produk.destroy', $product->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus produk {{ addslashes($product->name) }} beserta stoknya? Tindakan ini tidak dapat dibatalkan.');" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="w-8 h-8 rounded-lg bg-error-container text-on-error-container flex items-center justify-center hover:bg-error hover:text-white transition-all shadow-xs cursor-pointer" title="Hapus Produk">
                                        <span class="material-symbols-outlined text-[16px]">delete</span>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center text-outline">
                            <span class="material-symbols-outlined text-4xl mb-2 text-outline/50 block">inventory_2</span>
                            Tidak ada produk ditemukan. Silakan tambah produk baru!
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($products->hasPages())
        <div class="p-4 border-t border-surface-container">
            {{ $products->links() }}
        </div>
        @endif
    </div>

</div>
@endsection
