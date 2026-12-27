@extends('User.layout')

@section('title', 'Pelacakan Pesanan #' . $order->nomor_pesanan . ' - Baby Corner')

@section('content')
<div class="w-full max-w-[1280px] px-4 lg:px-8 mx-auto flex flex-col gap-6 pb-16">
    
    <!-- Breadcrumb -->
    <nav class="flex items-center gap-1.5 text-xs text-outline pt-2 flex-wrap">
        <a href="{{ route('dashboard') }}" class="hover:text-primary transition-colors">Beranda</a>
        <span class="material-symbols-outlined text-xs">chevron_right</span>
        <a href="{{ route('riwayat.index') }}" class="hover:text-primary transition-colors">Riwayat Pembelian</a>
        <span class="material-symbols-outlined text-xs">chevron_right</span>
        <span class="text-on-surface font-semibold">Pelacakan Pesanan #{{ $order->nomor_pesanan }}</span>
    </nav>

    @php
        $batal = $order->status_pesanan === \App\Models\Order::STATUS_DIBATALKAN;
        $steps = [
            1 => [\App\Models\Order::STATUS_MENUNGGU_PEMBAYARAN, 'Menunggu Pembayaran', 'payments', 'Segera selesaikan pembayaran agar pesanan segera dikemas.'],
            2 => [\App\Models\Order::STATUS_DIPROSES, 'Dikemas', 'inventory_2', 'Pesananmu sedang dikemas dan disiapkan untuk dikirim.'],
            3 => [\App\Models\Order::STATUS_DIKIRIM, 'Dikirim', 'local_shipping', 'Paket sedang dalam perjalanan. Tekan Pesanan Diterima setelah paketnya sampai dengan baik.'],
            4 => [\App\Models\Order::STATUS_SELESAI, 'Selesai', 'check_circle', 'Pesanan telah selesai diterima. Terima kasih telah berbelanja di Baby Corner.'],
        ];
        $currentRank = collect($steps)->search(fn ($s) => $s[0] === $order->status_pesanan) ?: 1;
        // waktu tiap tahap diambil dari riwayat
        $waktu = $order->histories->keyBy('status');
    @endphp

    <!-- Status pesanan dan jalurnya (FRI-05) -->
    <section class="neu rounded-ui-lg p-4 sm:p-10">
        <div class="flex flex-col gap-6 md:flex-row md:items-start md:justify-between">
            <div class="max-w-xl space-y-2">
                <p class="text-ui-small text-ui-muted">
                    <span class="font-semibold tabular-nums text-ui-foreground">#{{ $order->nomor_pesanan }}</span>
                    · {{ $order->tanggal_pesanan->locale('id')->translatedFormat('j F Y, H:i') }} WIB
                </p>
                <h1 class="text-3xl font-semibold sm:text-4xl">{{ $order->status_label }}</h1>
                <p class="text-ui-body text-ui-secondary">
                    {{ $batal ? 'Proses transaksi dihentikan. Seluruh alokasi stok produk telah dikembalikan ke toko.' : $steps[$currentRank][3] }}
                </p>
            </div>

            @if($order->status_pesanan === \App\Models\Order::STATUS_MENUNGGU_PEMBAYARAN)
                <x-ui::button :href="route('pesanan.pembayaran', $order)">Bayar Sekarang</x-ui::button>
            @elseif($order->status_pesanan === \App\Models\Order::STATUS_DIKIRIM)
                <form action="{{ route('pesanan.terima', $order) }}" method="POST" class="shrink-0"
                      onsubmit="return confirm('Konfirmasi bahwa Anda telah menerima pesanan ini dengan kondisi baik? Status akan diselesaikan.');">
                    @csrf
                    <x-ui::button type="submit"><span class="material-symbols-outlined text-[18px]">check_circle</span> Pesanan Diterima</x-ui::button>
                </form>
            @endif
        </div>

        @unless($batal)
            <ol class="mt-10 grid grid-cols-4" aria-label="Perjalanan pesanan">
                @foreach($steps as $rank => [$status, $title, $icon])
                    @php
                        $isDone = $currentRank > $rank || ($rank === 4 && $currentRank === 4);
                        $isActive = $currentRank === $rank && !$isDone;
                    @endphp
                    <li class="relative flex min-w-0 flex-col items-center gap-2 px-0.5 text-center" @if($isActive) aria-current="step" @endif>
                        @if($rank > 1)
                            <span aria-hidden="true" class="absolute right-1/2 top-5 w-full border-t-2 sm:top-6 {{ $currentRank >= $rank ? 'border-ui-primary' : 'border-dashed border-ui-muted/40' }}"></span>
                        @endif
                        <span class="relative flex h-10 w-10 items-center justify-center rounded-full sm:h-12 sm:w-12 {{ $isDone ? 'bg-ui-primary text-white' : ($isActive ? 'border-2 border-ui-primary bg-ui-card text-ui-primary ring-4 ring-ui-primary/15' : 'border border-ui-border bg-ui-raised text-ui-muted') }}">
                            <span class="material-symbols-outlined text-[20px]">{{ $isDone ? 'check' : $icon }}</span>
                        </span>
                        <span class="text-[10px] leading-tight sm:text-ui-small {{ $isDone || $isActive ? 'font-bold text-ui-foreground' : 'text-ui-muted' }}">{{ $title }}</span>
                        @if($currentRank >= $rank && $waktu->has($status))
                            <span class="hidden text-ui-meta tabular-nums text-ui-muted sm:block">{{ $waktu[$status]->created_at->locale('id')->translatedFormat('j M, H:i') }}</span>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endunless
    </section>

    <!-- KARTU INFORMASI RESI & KURIR (Bila Ada) -->
    @if($order->kurir || $order->nomor_resi)
        <div class="bg-surface-container-lowest rounded-3xl p-6 border border-surface-container shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-2xl">local_shipping</span>
                </div>
                <div>
                    <span class="text-xs text-outline block">Kurir / Ekspedisi Pengiriman:</span>
                    <h3 class="text-sm font-bold text-on-surface">{{ $order->kurir ?: 'Ekspedisi Rekanan' }}</h3>
                </div>
            </div>

            @if($order->nomor_resi)
                <div class="flex items-center gap-2 bg-surface-container-low px-4 py-2.5 rounded-2xl border border-surface-container">
                    <div>
                        <span class="text-[10px] text-outline font-semibold block">Nomor Resi:</span>
                        <span id="nomor-resi-text" class="text-xs font-mono font-bold text-on-surface">{{ $order->nomor_resi }}</span>
                    </div>
                    <button type="button" 
                            onclick="navigator.clipboard.writeText('{{ $order->nomor_resi }}'); alert('Nomor resi {{ $order->nomor_resi }} berhasil disalin ke clipboard!');" 
                            title="Salin Nomor Resi"
                            class="ml-2 px-2.5 py-1.5 rounded-xl bg-surface-container text-primary text-[11px] font-bold hover:bg-surface-container-high transition-colors flex items-center gap-1 cursor-pointer">
                        <span class="material-symbols-outlined text-xs">content_copy</span>
                        <span>Salin</span>
                    </button>
                </div>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        
        <!-- Kolom Kiri: Riwayat Status & Daftar Item (8 kolom) -->
        <div class="lg:col-span-8 space-y-6">

            <!-- Riwayat status (FRI-05), terbaru di bawah -->
            <div class="bg-surface-container-lowest rounded-3xl p-6 sm:p-8 border border-surface-container shadow-xs space-y-5">
                <h2 class="text-base font-bold text-on-surface border-b border-surface-container pb-3">Riwayat Perjalanan Pesanan</h2>

                <ol>
                    @forelse($order->histories as $history)
                        <li class="relative pl-8 pb-6 last:pb-0">
                            @unless($loop->last)
                                <span aria-hidden="true" class="absolute left-[7px] top-5 bottom-0 border-l-2 border-dashed border-ui-muted/40"></span>
                            @endunless
                            <span aria-hidden="true" class="absolute left-0 top-1 h-4 w-4 rounded-full border-2 border-ui-primary {{ $loop->last ? 'bg-ui-primary ring-4 ring-ui-primary/15' : 'bg-ui-card' }}"></span>

                            <div class="flex flex-wrap items-baseline justify-between gap-x-3">
                                <p class="text-ui-body font-bold text-ui-foreground">{{ $history->status_label }}</p>
                                <p class="text-ui-meta tabular-nums text-ui-muted">{{ $history->created_at->locale('id')->translatedFormat('j M Y, H:i') }} WIB</p>
                            </div>
                            @if($history->catatan)
                                <p class="mt-1 text-ui-small text-ui-secondary">{{ $history->catatan }}</p>
                            @endif
                            @if($history->changer)
                                <p class="mt-0.5 text-ui-meta text-ui-muted">Oleh {{ $history->changer->name }}</p>
                            @endif
                        </li>
                    @empty
                        <li class="text-ui-small text-ui-muted">Belum ada riwayat tercatat untuk pesanan ini.</li>
                    @endforelse
                </ol>
            </div>

            <!-- Daftar Produk -->
            <div class="bg-surface-container-lowest rounded-3xl p-6 sm:p-8 border border-surface-container shadow-xs space-y-5">
                <div class="flex items-center gap-2.5 border-b border-surface-container pb-3">
                    <span class="material-symbols-outlined text-primary text-xl">shopping_bag</span>
                    <h2 class="text-base font-bold text-on-surface">Daftar Produk yang Dipesan</h2>
                </div>

                <div class="divide-y divide-surface-container">
                    @foreach($order->items as $item)
                        @php
                            $variant = $item->variant;
                            $product = $item->product ?: $variant?->product;
                        @endphp
                        <div class="py-4 first:pt-0 last:pb-0 flex items-start gap-4">
                            <!-- Foto Produk -->
                            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-surface-container overflow-hidden shrink-0 border border-surface-container flex items-center justify-center">
                                @if($product)
                                    <x-ui::product-photo :product="$product" />
                                @else
                                    <span class="material-symbols-outlined text-outline text-2xl">checkroom</span>
                                @endif
                            </div>

                            <!-- Info Item -->
                            <div class="flex-1 min-w-0">
                                <h3 class="font-bold text-sm text-on-surface line-clamp-1">{{ $item->nama_produk }}</h3>
                                <div class="flex items-center gap-2 text-xs text-outline mt-0.5">
                                    <span>Varian: <strong class="text-on-surface-variant">{{ $item->varian_label }}</strong></span>
                                    <span>•</span>
                                    <span>Jumlah: <strong class="text-on-surface-variant">{{ $item->jumlah }} pcs</strong></span>
                                </div>
                                <div class="text-xs text-on-surface-variant mt-1">
                                    {{ rupiah($item->harga_satuan) }} × {{ $item->jumlah }}
                                </div>
                            </div>

                            <!-- Subtotal Item -->
                            <div class="text-right shrink-0">
                                <span class="font-bold text-sm text-on-surface">{{ rupiah($item->subtotal) }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Data Pengiriman -->
            <div class="bg-surface-container-lowest rounded-3xl p-6 sm:p-8 border border-surface-container shadow-xs space-y-4">
                <div class="flex items-center gap-2.5 border-b border-surface-container pb-3">
                    <span class="material-symbols-outlined text-primary text-xl">local_shipping</span>
                    <h2 class="text-base font-bold text-on-surface">Informasi Pengiriman</h2>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div class="space-y-1">
                        <span class="text-outline block">Nama Penerima</span>
                        <p class="font-bold text-on-surface text-sm">{{ $order->nama_penerima }}</p>
                    </div>

                    <div class="space-y-1">
                        <span class="text-outline block">Nomor Telepon</span>
                        <p class="font-semibold text-on-surface">{{ $order->telepon_penerima }}</p>
                    </div>

                    <div class="sm:col-span-2 space-y-1 pt-1">
                        <span class="text-outline block">Alamat Tujuan</span>
                        <p class="font-medium text-on-surface leading-relaxed">{{ $order->alamat_pengiriman }}</p>
                    </div>

                    @if($order->catatan)
                        <div class="sm:col-span-2 space-y-1 pt-1 border-t border-surface-container">
                            <span class="text-outline block">Catatan untuk Penjual</span>
                            <p class="text-on-surface-variant italic">"{{ $order->catatan }}"</p>
                        </div>
                    @endif
                </div>
            </div>

        </div>

        <!-- Kolom Kanan: Rincian Pembayaran & Aksi (4 kolom) -->
        <div class="lg:col-span-4 space-y-6 lg:sticky lg:top-24">
            
            <!-- Ringkasan Pembayaran -->
            <div class="bg-surface-container-lowest rounded-3xl p-6 sm:p-7 border border-surface-container shadow-xs space-y-5">
                <h3 class="text-base font-bold text-on-surface border-b border-surface-container pb-3">
                    Informasi Pembayaran
                </h3>

                <div class="space-y-3 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-outline">Metode Pembayaran</span>
                        <span class="font-bold text-on-surface">{{ $order->payment?->metode_label ?? 'QRIS' }}</span>
                    </div>

                    <div class="flex items-center justify-between">
                        <span class="text-outline">Status Pembayaran</span>
                        <span class="font-bold px-2.5 py-0.5 rounded-full text-[11px] {{ $order->payment?->status_pembayaran === \App\Models\Payment::STATUS_LUNAS ? 'bg-green-100 text-green-800' : ($order->payment?->status_pembayaran === \App\Models\Payment::STATUS_MENUNGGU_VERIFIKASI ? 'bg-blue-100 text-blue-800' : ($order->payment?->status_pembayaran === \App\Models\Payment::STATUS_DITOLAK ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800')) }}">
                            {{ $order->payment?->status_label ?? 'Belum Bayar' }}
                        </span>
                    </div>

                    @if($order->payment?->tanggal_bayar)
                        <div class="flex items-center justify-between">
                            <span class="text-outline">Waktu Pembayaran</span>
                            <span class="text-on-surface">{{ $order->payment->tanggal_bayar->locale('id')->translatedFormat('j M Y, H:i') }}</span>
                        </div>
                    @endif

                </div>

                <!-- Rincian Biaya -->
                <div class="space-y-2.5 text-xs border-t border-surface-container pt-4">
                    <div class="flex items-center justify-between text-on-surface-variant">
                        <span>Subtotal Produk</span>
                        <span class="font-semibold text-on-surface">{{ rupiah($order->items->sum('subtotal')) }}</span>
                    </div>

                    <div class="flex items-center justify-between text-on-surface-variant">
                        <span>Ongkos Kirim</span>
                        <span class="font-semibold text-primary">GRATIS</span>
                    </div>

                    <div class="flex items-center justify-between text-sm font-bold text-on-surface pt-3 border-t border-surface-container">
                        <span>Total Pembayaran</span>
                        <span class="text-lg text-primary">{{ rupiah($order->total_harga) }}</span>
                    </div>
                </div>

                <!-- Tombol Aksi Pesanan -->
                <div class="pt-2 space-y-3">
                    @if($order->canBeCancelled())
                        <a href="{{ route('pesanan.pembayaran', $order) }}" 
                           class="w-full h-11 rounded-xl bg-primary text-white text-xs font-bold hover:bg-primary/90 transition-all flex items-center justify-center gap-2 shadow-sm">
                            <span class="material-symbols-outlined text-base">payments</span>
                            <span>Lanjutkan Pembayaran</span>
                        </a>

                        <form action="{{ route('pesanan.cancel', $order) }}" 
                              method="POST" 
                              onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pesanan ini? Stok produk akan dikembalikan ke toko.');">
                            @csrf
                            <button type="submit" 
                                    class="w-full h-10 rounded-xl bg-surface-container-low text-error text-xs font-bold hover:bg-rose-50 transition-colors flex items-center justify-center gap-1.5 border border-error/20 cursor-pointer">
                                <span class="material-symbols-outlined text-sm">close</span>
                                <span>Batalkan Pesanan</span>
                            </button>
                        </form>
                    @endif

                    <a href="{{ route('pesanan.show', $order) }}" 
                       class="w-full h-10 rounded-xl bg-surface-container text-on-surface text-xs font-bold hover:bg-surface-container-high transition-colors flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-base">visibility</span>
                        <span>Lihat Rincian Pesanan</span>
                    </a>

                    <!-- Hubungi Bantuan WhatsApp (FRI-16) -->
                    @if(\App\Support\WhatsApp::orderLink($order))
                        <a href="{{ \App\Support\WhatsApp::orderLink($order) }}" 
                           target="_blank" 
                           rel="noopener noreferrer" 
                           class="w-full h-10 rounded-xl bg-emerald-50 text-emerald-800 text-xs font-bold hover:bg-emerald-100 transition-colors flex items-center justify-center gap-2 border border-emerald-200">
                            <span class="material-symbols-outlined text-emerald-600 text-base">chat</span>
                            <span>Tanya soal pesanan ini</span>
                        </a>
                    @endif

                    <a href="{{ route('riwayat.index') }}" 
                       class="w-full h-10 rounded-xl bg-surface-container-low text-on-surface-variant text-xs font-bold hover:text-primary transition-colors flex items-center justify-center gap-1.5">
                        <span class="material-symbols-outlined text-sm">arrow_back</span>
                        <span>Kembali ke Riwayat Pembelian</span>
                    </a>
                </div>

            </div>

        </div>

    </div>

</div>
@endsection

