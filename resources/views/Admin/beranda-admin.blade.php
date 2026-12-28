<!DOCTYPE html>
<html lang="id" style="">
<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="web_dashboard" name="shell-type">
    <title>Baby Corner - Admin Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,600;0,700;1,400&amp;display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet">
    <style>
        @layer base {
            html, body { margin: 0; padding: 0; }
            body { overscroll-behavior: none; }
            main>:first-child { margin-top: 0 !important; }
            main>:last-child { margin-bottom: 0 !important; }
        }
        ::-webkit-scrollbar { display: none; }
    </style>
    <script src="https://cdn.tailwindcss.com"></script>
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "surface-container": "#e7eeff",
                        "surface-container-lowest": "#ffffff",
                        "on-surface": "#111c2c",
                        "tertiary-fixed-dim": "#feb69a",
                        "outline-variant": "#c0c7ce",
                        "on-secondary-container": "#356f50",
                        "on-background": "#111c2c",
                        "on-secondary-fixed": "#002111",
                        "surface": "#f9f9ff",
                        "on-tertiary-fixed-variant": "#6b3a25",
                        "on-primary-fixed-variant": "#004c6a",
                        "inverse-surface": "#263142",
                        "primary-fixed-dim": "#92cef3",
                        "surface-variant": "#d8e3fa",
                        "on-primary": "#ffffff",
                        "surface-bright": "#f9f9ff",
                        "on-surface-variant": "#40484d",
                        "surface-container-low": "#f0f3ff",
                        "primary": "#23456f",
                        "error-container": "#ffdad6",
                        "primary-fixed": "#c5e7ff",
                        "surface-container-high": "#dee8ff",
                        "primary-container": "#7c93b5",
                        "on-tertiary-container": "#562916",
                        "on-error-container": "#93000a",
                        "on-secondary": "#ffffff",
                        "on-tertiary": "#ffffff",
                        "on-primary-container": "#003a52",
                        "surface-container-highest": "#d8e3fa",
                        "surface-tint": "#23456f",
                        "background": "#f9f9ff",
                        "on-primary-fixed": "#001e2d",
                        "inverse-on-surface": "#ebf1ff",
                        "secondary-fixed-dim": "#97d4ae",
                        "inverse-primary": "#92cef3",
                        "tertiary-container": "#d18f75",
                        "on-secondary-fixed-variant": "#125134",
                        "secondary": "#2f694a",
                        "tertiary": "#87503a",
                        "on-error": "#ffffff",
                        "surface-dim": "#cfdaf1",
                        "tertiary-fixed": "#ffdbce",
                        "error": "#ba1a1a",
                        "outline": "#71787e",
                        "on-tertiary-fixed": "#351001",
                        "secondary-fixed": "#b2f1c8",
                        "secondary-container": "#b2f1c8"
                    },
                    borderRadius: { DEFAULT: "0.25rem", lg: "0.5rem", xl: "0.75rem", full: "9999px" },
                    spacing: {
                        "space-xs": "0.25rem",
                        "space-lg": "1.5rem",
                        "space-sm": "0.5rem",
                        "space-md": "1rem",
                        "space-xl": "2.5rem",
                        margin: "2rem",
                        "gutter-mobile": "1rem",
                        gutter: "1.5rem",
                        "margin-mobile": "1rem"
                    },
                    fontFamily: {
                        "headline-lg-mobile": ["Plus Jakarta Sans"],
                        "headline-sm": ["Plus Jakarta Sans"],
                        "display-hero": ["Plus Jakarta Sans"],
                        "body-lg": ["Plus Jakarta Sans"],
                        "body-md": ["Plus Jakarta Sans"],
                        "title-md": ["Plus Jakarta Sans"],
                        "display-hero-mobile": ["Plus Jakarta Sans"],
                        "label-md": ["Plus Jakarta Sans"],
                        "headline-lg": ["Plus Jakarta Sans"],
                        "label-sm": ["Plus Jakarta Sans"],
                        "headline-md": ["Plus Jakarta Sans"]
                    },
                    fontSize: {
                        "headline-lg-mobile": ["26px", { lineHeight: "34px", letterSpacing: "-0.01em", fontWeight: "600" }],
                        "headline-sm": ["20px", { lineHeight: "28px", fontWeight: "600" }],
                        "display-hero": ["48px", { lineHeight: "56px", letterSpacing: "-0.02em", fontWeight: "700" }],
                        "body-lg": ["16px", { lineHeight: "26px", fontWeight: "400" }],
                        "body-md": ["14px", { lineHeight: "22px", fontWeight: "400" }],
                        "title-md": ["18px", { lineHeight: "26px", fontWeight: "600" }],
                        "display-hero-mobile": ["32px", { lineHeight: "40px", letterSpacing: "-0.01em", fontWeight: "700" }],
                        "label-md": ["13px", { lineHeight: "18px", letterSpacing: "0.01em", fontWeight: "600" }],
                        "headline-lg": ["36px", { lineHeight: "44px", letterSpacing: "-0.015em", fontWeight: "700" }],
                        "label-sm": ["11px", { lineHeight: "16px", letterSpacing: "0.02em", fontWeight: "600" }],
                        "headline-md": ["24px", { lineHeight: "32px", letterSpacing: "-0.01em", fontWeight: "600" }]
                    }
                }
            }
        }
    </script>
    <x-ui::theme />
    <x-ui::admin-theme />
    <style>[x-cloak]{display:none !important}</style>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>
</head>
<body class="bg-surface font-body-md text-on-surface antialiased">

    <!-- ASIDE SIDEBAR (dipindah ke partial bersama) -->
    @include('Admin.Partials.sidebar')

    <!-- WRAPPER MAIN dan HEADER -->
    <div class="pl-72 flex flex-col min-h-screen">
        
        <x-ui::admin-navbar title="Dashboard" />

        <!-- MAIN CONTENT AREA -->
        <main class="flex-1 w-full pt-28 bg-surface px-8 pb-12">
            <div class="flex flex-col w-full gap-8">
                
                <x-ui::admin-hero
                    :pending="$pendingOrdersCount ?? 0"
                    :low="count($lowStockProducts ?? [])"
                    :out="count($outOfStockProducts ?? [])"
                    :products="$totalProducts ?? 0"
                    :locations="$totalLocations ?? 0" />

                <!-- ANALISIS PENJUALAN dan BAZAR (Anggota 3) -->
                <x-bi.beranda-analytics />

                <!-- PESANAN PERLU DIPROSES -->
                <div class="bg-surface-container-lowest rounded-2xl border border-surface-container shadow-xs p-6 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-xl">receipt_long</span>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-sm font-bold text-on-surface">Pesanan perlu dikemas</h3>
                                    <span id="dashboard-pending-orders-count"
                                          class="inline-flex items-center justify-center px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ ($pendingOrdersCount ?? 0) > 0 ? 'bg-error text-on-error' : 'bg-surface-container text-on-surface-variant' }}">
                                        {{ $pendingOrdersCount ?? 0 }}
                                    </span>
                                </div>
                                <p class="text-xs text-on-surface-variant">Pesanan pelanggan yang perlu dikemas atau sedang diproses untuk dikirim.</p>
                            </div>
                        </div>

                        <a href="{{ route('admin.pesanan.index') }}" class="text-xs font-semibold text-primary hover:underline shrink-0">
                            Kelola Semua Pesanan &rarr;
                        </a>
                    </div>

                    @if(($pendingOrders ?? collect())->isNotEmpty())
                        <div class="divide-y divide-surface-container-low">
                            @foreach($pendingOrders as $order)
                                @php
                                    $isBaru = $order->status_pesanan === \App\Models\Order::STATUS_MENUNGGU_VERIFIKASI;
                                    $waktuRelatif = ($order->tanggal_pesanan ?? $order->created_at)?->locale('id')->diffForHumans();
                                    $namaPelanggan = $order->user?->name ?? $order->nama_penerima;
                                @endphp
                                <div class="py-3 first:pt-1 last:pb-1 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                                    <div class="flex items-start sm:items-center gap-3 min-w-0">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="font-bold font-mono text-primary">#{{ $order->nomor_pesanan }}</span>
                                                @if($isBaru)
                                                    <span class="px-1.5 py-0.5 rounded bg-blue-600 text-white text-[10px] font-bold ">Baru</span>
                                                @endif
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $isBaru ? 'bg-blue-100 text-blue-800' : 'bg-teal-100 text-teal-800' }}">
                                                    {{ $order->status_label }}
                                                </span>
                                            </div>
                                            <div class="text-on-surface-variant mt-0.5">
                                                <span class="font-semibold text-on-surface">{{ $namaPelanggan }}</span>
                                                <span class="text-outline mx-1">•</span>
                                                <span>{{ $waktuRelatif }}</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0">
                                        <span class="font-bold text-on-surface">{{ rupiah($order->total_harga) }}</span>
                                        <a href="{{ route('admin.pesanan.show', $order) }}"
                                           class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-xl bg-primary text-on-primary text-[11px] font-bold hover:bg-surface-tint transition-all shadow-xs">
                                            <span>Proses</span>
                                            <span class="material-symbols-outlined text-xs">arrow_forward</span>
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="py-8 text-center rounded-xl bg-surface-container-low/60 border border-surface-container text-xs text-outline space-y-1">
                            <span class="material-symbols-outlined text-3xl text-secondary block">task_alt</span>
                            <p class="font-semibold text-on-surface">Tidak ada pesanan yang perlu diproses saat ini.</p>
                            <p class="text-[11px]">Pesanan baru atau yang perlu dikemas akan tampil di sini.</p>
                        </div>
                    @endif
                </div>

                <!-- PERINGATAN STOK HABIS dan MENIPIS (Fitur 11 Alert Section) -->
                @if(count($outOfStockProducts ?? []) > 0 || count($lowStockProducts ?? []) > 0)
                <div class="bg-surface-container-lowest p-6 rounded-2xl border border-amber-200/80 shadow-xs space-y-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-amber-600 text-xl">notification_important</span>
                            <h3 class="text-sm font-bold text-on-surface">Stok menipis dan habis</h3>
                        </div>
                        <a href="{{ route('admin.pemesanan.create') }}" class="px-3.5 py-1.5 rounded-full bg-primary text-on-primary text-xs font-semibold hover:bg-surface-tint transition-all flex items-center gap-1.5 shadow-xs">
                            <span class="material-symbols-outlined text-sm">add_shopping_cart</span>
                            <span>Pesan ke Pemasok Sekarang</span>
                        </a>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                        @foreach($outOfStockProducts as $prod)
                            <div class="p-3.5 rounded-xl bg-red-50 border border-red-200 flex items-center justify-between text-xs">
                                <div>
                                    <div class="font-bold text-red-900">{{ $prod->name }}</div>
                                    <div class="text-[11px] text-red-700">SKU: {{ $prod->sku }} • Varian: {{ $prod->variants->pluck('variant_label')->filter()->implode(', ') ?: '-' }}</div>
                                </div>
                                <span class="px-2.5 py-1 rounded-full bg-red-600 text-white font-bold text-[10px]">Stok 0</span>
                            </div>
                        @endforeach

                        @foreach($lowStockProducts as $prod)
                            <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 flex items-center justify-between text-xs">
                                <div>
                                    <div class="font-bold text-amber-900">{{ $prod->name }}</div>
                                    <div class="text-[11px] text-amber-700">SKU: {{ $prod->sku }} • Varian: {{ $prod->variants->pluck('variant_label')->filter()->implode(', ') ?: '-' }}</div>
                                    <div class="text-[11px] text-amber-700">Sisa: {{ $prod->total_stock }} pcs (Min: {{ $prod->min_stock }})</div>
                                </div>
                                <span class="px-2.5 py-1 rounded-full bg-amber-500 text-white font-bold text-[10px]">Menipis</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

                <!-- DAFTAR PEMESANAN TERBARU KE PEMASOK -->
                <div class="bg-surface-container-lowest rounded-2xl border border-surface-container shadow-xs p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <div class="space-y-0.5">
                            <h3 class="text-sm font-bold text-on-surface">Riwayat Pemesanan ke Pemasok Terbaru</h3>
                            <p class="text-xs text-on-surface-variant">Catatan pesanan barang restock ke supplier</p>
                        </div>
                        <a href="{{ route('admin.pemesanan.index') }}" class="text-xs font-semibold text-primary hover:underline">Lihat Semua &rarr;</a>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-surface-container text-outline font-semibold">
                                    <th class="py-3 px-3">No. PO</th>
                                    <th class="py-3 px-3">Pemasok</th>
                                    <th class="py-3 px-3">Tujuan Stok</th>
                                    <th class="py-3 px-3">Tanggal Pesan</th>
                                    <th class="py-3 px-3">Total Biaya</th>
                                    <th class="py-3 px-3">Status</th>
                                    <th class="py-3 px-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-surface-container-low">
                                @forelse($recentOrders ?? [] as $po)
                                <tr class="hover:bg-surface-container-low/50 transition-colors">
                                    <td class="py-3 px-3 font-semibold text-primary">{{ $po->po_number }}</td>
                                    <td class="py-3 px-3 font-medium text-on-surface">{{ $po->supplier->name ?? '-' }}</td>
                                    <td class="py-3 px-3 text-on-surface-variant">{{ $po->targetLocation->name ?? '-' }}</td>
                                    <td class="py-3 px-3 text-on-surface-variant">{{ date('d M Y', strtotime($po->order_date)) }}</td>
                                    <td class="py-3 px-3 font-semibold text-on-surface">Rp {{ number_format($po->total_amount, 0, ',', '.') }}</td>
                                    <td class="py-3 px-3">
                                        @if($po->status === 'received')
                                            <span class="px-2.5 py-1 rounded-full bg-secondary-container text-on-secondary-container font-semibold text-[10px]">Barang Diterima</span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 font-semibold text-[10px]">Menunggu Barang</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3 text-right">
                                        @if($po->status === 'pending')
                                            <a href="{{ route('admin.penerimaan.show', $po->id) }}" class="px-3 py-1 rounded-lg bg-primary text-on-primary text-[11px] font-semibold hover:bg-surface-tint transition-all">
                                                Proses Terima
                                            </a>
                                        @else
                                            <a href="{{ route('admin.pemesanan.show', $po->id) }}" class="px-3 py-1 rounded-lg bg-surface-container text-on-surface text-[11px] font-semibold hover:bg-surface-container-high transition-all">
                                                Detail
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="py-6 text-center text-outline">Belum ada data pemesanan.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </main>

        <!-- FOOTER -->
        <footer class="w-full bg-surface-container-low py-space-md">
            <div class="w-full px-8 flex flex-col md:flex-row items-center justify-between gap-2 text-on-surface-variant font-label-sm text-label-sm">
                <div>© 2026 Baby Corner</div>
                <div class="flex items-center gap-space-md"></div>
            </div>
        </footer>

    </div>

    @include('Admin.Partials.order-notifications')
    <x-ui::motion />
    @stack('scripts')
</body>
</html>