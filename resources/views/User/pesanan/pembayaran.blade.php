@extends('User.layout')

@section('title', 'Pembayaran Pesanan #' . $order->nomor_pesanan . ' - Baby Corner')

@section('content')
@php
    $menunggu = $order->status_pesanan === \App\Models\Order::STATUS_MENUNGGU_PEMBAYARAN;
    $lunas = $order->payment?->status_pembayaran === \App\Models\Payment::STATUS_LUNAS;
@endphp
<div class="w-full max-w-[560px] px-4 mx-auto flex flex-col gap-6 pb-16">

    <nav class="flex items-center gap-1.5 text-xs text-outline pt-2 flex-wrap">
        <a href="{{ route('riwayat.index') }}" class="hover:text-primary">Riwayat Pembelian</a>
        <span class="material-symbols-outlined text-xs">chevron_right</span>
        <a href="{{ route('pesanan.show', $order) }}" class="hover:text-primary">Pesanan #{{ $order->nomor_pesanan }}</a>
    </nav>

    <div class="bg-surface-container-lowest rounded-3xl p-6 sm:p-8 border border-surface-container shadow-xs space-y-5 text-center">
        <div>
            <h1 class="text-2xl font-bold text-on-surface">{{ $menunggu ? 'Bayar dengan QRIS' : $order->status_label }}</h1>
            <p class="text-xs text-outline mt-1 font-mono">#{{ $order->nomor_pesanan }}</p>
        </div>

        <div>
            <span class="text-xs text-outline block">Total Pembayaran</span>
            <span class="text-3xl font-bold text-primary">{{ rupiah($order->total_harga) }}</span>
        </div>

        @if($menunggu)
            {{-- Hitung mundur. Sisa detik dari server supaya tidak tergantung jam komputer pelanggan. --}}
            <div class="rounded-2xl bg-surface-container-low py-3">
                <span class="block text-xs text-outline">Sisa waktu pembayaran</span>
                <span id="hitung-mundur" data-sisa="{{ max(0, (int) now()->diffInSeconds($order->batasBayar())) }}" role="timer" class="text-3xl font-bold tabular-nums text-on-surface">--:--:--</span>
            </div>
            <p class="text-xs text-on-surface-variant">Bayar sebelum <strong>{{ $order->batasBayar()->setTimezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</strong>. Lewat dari itu pesanan batal otomatis.</p>
        @endif

        @if($menunggu && $order->payment?->qr_url && !$qrisError)
            <img src="{{ $order->payment->qr_url }}" alt="Kode QRIS untuk pesanan {{ $order->nomor_pesanan }}" class="mx-auto w-full max-w-[320px] rounded-2xl bg-white p-3">
            @unless(config('services.midtrans.is_production'))
                {{-- Sandbox: alamat ini ditempel di simulator Midtrans --}}
                <div x-data="{ disalin: false }" class="rounded-2xl bg-surface-container-low p-3 text-left text-xs space-y-2">
                    <label for="qr-url" class="font-semibold text-on-surface">Alamat gambar QR (untuk uji coba)</label>
                    <div class="flex gap-2">
                        <input id="qr-url" type="text" readonly value="{{ $order->payment->qr_url }}" onclick="this.select()" class="min-w-0 flex-1 rounded-xl border border-surface-container bg-surface-container-lowest px-3 py-2">
                        <button type="button" @click="navigator.clipboard.writeText(@js($order->payment->qr_url)); disalin = true" class="rounded-xl bg-primary px-4 font-bold text-white cursor-pointer" x-text="disalin ? 'Tersalin' : 'Salin'">Salin</button>
                    </div>
                    <a href="https://simulator.sandbox.midtrans.com/v2/qris/index" target="_blank" rel="noopener noreferrer" class="font-semibold text-primary underline">Buka simulator QRIS Midtrans</a>
                </div>
            @endunless
            <ol class="text-xs text-on-surface-variant text-left list-decimal list-inside space-y-1">
                <li>Buka GoPay, OVO, Dana, ShopeePay, atau m-banking.</li>
                <li>Pindai kode QR di atas dan pastikan nominalnya sama.</li>
                <li>Selesaikan pembayaran. Halaman ini berubah sendiri.</li>
            </ol>
            <p class="text-xs font-semibold text-amber-700" role="status">Menunggu pembayaran…</p>
        @elseif($menunggu && $simulasi)
            {{-- Gambar pola saja, bukan kode QR yang bisa dipindai --}}
            <div class="relative mx-auto w-full max-w-[280px] rounded-2xl bg-white p-4">
                <svg viewBox="0 0 25 25" class="w-full" shape-rendering="crispEdges" role="img" aria-label="Gambar QR simulasi">
                    @php $seed = md5($order->nomor_pesanan); @endphp
                    @for($y = 0; $y < 25; $y++)
                        @for($x = 0; $x < 25; $x++)
                            @if(!(($x < 8 || $x > 16) && $y < 8) && !($x < 8 && $y > 16) && hexdec($seed[($x * 7 + $y * 13 + $x * $y) % 32]) % 2)
                                <rect x="{{ $x }}" y="{{ $y }}" width="1" height="1" fill="#111" />
                            @endif
                        @endfor
                    @endfor
                    @foreach([[0, 0], [18, 0], [0, 18]] as [$px, $py])
                        <rect x="{{ $px + 0.5 }}" y="{{ $py + 0.5 }}" width="6" height="6" fill="none" stroke="#111" />
                        <rect x="{{ $px + 2 }}" y="{{ $py + 2 }}" width="3" height="3" fill="#111" />
                    @endforeach
                </svg>
                <span class="absolute inset-x-0 top-1/2 -translate-y-1/2 -rotate-12 bg-amber-400 py-1 text-lg font-bold text-black">SIMULASI</span>
            </div>
            <p class="text-xs text-on-surface-variant">Mode percobaan: QR ini tidak bisa dipindai dan tidak ada uang yang dibayarkan.</p>
            <form action="{{ route('pesanan.simulasiBayar', $order) }}" method="POST">
                @csrf
                <button type="submit" class="w-full h-11 rounded-2xl bg-primary text-white text-xs font-bold cursor-pointer">Simulasikan Sudah Bayar</button>
            </form>
        @elseif($menunggu)
            <p class="rounded-2xl bg-amber-50 border border-amber-200 p-4 text-xs text-amber-900">{{ $qrisError ?? 'Kode QRIS belum tersedia. Muat ulang halaman ini.' }}</p>
        @elseif($lunas && $order->status_pesanan !== \App\Models\Order::STATUS_DIBATALKAN)
            <p class="rounded-2xl bg-green-50 border border-green-200 p-4 text-sm font-semibold text-green-900">Pembayaran diterima. Pesanan Anda sedang dikemas.</p>
        @endif

        <div class="flex flex-wrap justify-center gap-2 pt-2 border-t border-surface-container">
            <a href="{{ route('pesanan.lacak', $order) }}" class="mt-3 px-4 py-2 rounded-xl bg-primary text-white text-xs font-bold">Lacak Pesanan</a>
            <a href="{{ route('riwayat.index') }}" class="mt-3 px-4 py-2 rounded-xl bg-surface-container text-on-surface text-xs font-bold">Lihat Riwayat Pembelian</a>
            @if($order->canBeCancelled())
                <form action="{{ route('pesanan.cancel', $order) }}" method="POST" class="mt-3" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pesanan ini?');">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-xl border border-error text-error text-xs font-semibold cursor-pointer">Batalkan Pesanan</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection

@if($menunggu)
    @push('scripts')
    <script>
        (function () {
            const el = document.getElementById('hitung-mundur');
            const habis = Date.now() + Number(el.dataset.sisa) * 1000;
            const dua = (n) => String(n).padStart(2, '0');
            (function tik() {
                const s = Math.max(0, Math.round((habis - Date.now()) / 1000));
                el.textContent = dua(Math.floor(s / 3600)) + ':' + dua(Math.floor(s / 60) % 60) + ':' + dua(s % 60);
                if (s > 0) return setTimeout(tik, 1000);
                // Pembatalan otomatis dicek paling sering semenit sekali
                setTimeout(() => location.reload(), 65000);
            })();
        })();
    </script>
    @endpush
@endif

@if($menunggu && $order->payment?->qr_url && !$qrisError)
    @push('scripts')
    <script>
        (function cek() {
            setTimeout(async () => {
                try {
                    const res = await fetch(@json(route('pesanan.statusPembayaran', $order)), { headers: { Accept: 'application/json' } });
                    if (res.ok && (await res.json()).berubah) return location.reload();
                } catch (e) {}
                cek();
            }, 5000);
        })();
    </script>
    @endpush
@endif
