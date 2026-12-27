{{-- Kartu pesanan aktif di beranda: foto barang, status, total, dan jalur jahitan Dibayar → Selesai. --}}
@props(['order'])
@php
    [$langkah, $keterangan] = match($order->status_pesanan) {
        \App\Models\Order::STATUS_MENUNGGU_PEMBAYARAN => [0, 'Menunggu Anda menyelesaikan pembayaran.'],
        \App\Models\Order::STATUS_MENUNGGU_VERIFIKASI => [1, 'Pembayaran Anda sedang diverifikasi oleh admin.'],
        \App\Models\Order::STATUS_DIPROSES => [2, 'Pesanan sedang dikemas dan disiapkan untuk dikirim.'],
        \App\Models\Order::STATUS_DIKIRIM => [3, 'Pesanan sedang dalam perjalanan menuju alamat Anda.'],
        default => [0, 'Pantau perkembangan pesanan Anda.'],
    };
    $belumBayar = $order->status_pesanan === \App\Models\Order::STATUS_MENUNGGU_PEMBAYARAN;
    $tahap = [1 => ['Dibayar', 'payments'], 2 => ['Dikemas', 'inventory_2'], 3 => ['Dikirim', 'local_shipping'], 4 => ['Selesai', 'check_circle']];
    $barang = $order->items()->with('product')->get();
    $pertama = $barang->first();
    $tanggal = $order->tanggal_pesanan ?? $order->created_at;
@endphp
<section class="neu overflow-hidden rounded-ui-lg p-5 sm:p-8">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="text-2xl font-semibold">Pesanan Terakhir Anda</h2>
        <p class="text-ui-small text-ui-muted">
            <span class="font-semibold tabular-nums text-ui-foreground">#{{ $order->nomor_pesanan }}</span>
            @if($tanggal) · {{ \Carbon\Carbon::parse($tanggal)->locale('id')->translatedFormat('j F Y') }} @endif
        </p>
    </div>

    <div class="mt-5 grid grid-cols-1 items-center gap-5 md:grid-cols-[auto_1fr_auto]">
        @if($pertama)
            <div class="neu-in relative h-28 w-28 rounded-ui p-2">
                @if($pertama->product)
                    <x-ui::product-photo :product="$pertama->product" class="rounded-ui-sm" />
                @else
                    <span class="material-symbols-outlined flex h-full items-center justify-center text-3xl text-ui-muted">styler</span>
                @endif
                @if($barang->count() > 1)
                    <span class="absolute -right-2 -top-2 rounded-full bg-ui-primary px-2 py-0.5 text-ui-meta font-bold text-white">+{{ $barang->count() - 1 }}</span>
                @endif
            </div>
        @endif

        <div class="min-w-0 space-y-2">
            <span class="inline-flex items-center gap-2 rounded-full bg-ui-primary px-3 py-1 text-ui-meta font-bold text-white">
                <span class="h-1.5 w-1.5 rounded-full bg-white"></span>{{ $order->status_label }}
            </span>
            <p class="text-ui-body text-ui-secondary">{{ $keterangan }}</p>
            @if($pertama)
                <p class="truncate text-ui-small text-ui-muted">{{ $pertama->nama_produk }} · {{ $barang->sum('jumlah') }} barang</p>
            @endif
        </div>

        <div class="flex flex-col gap-3 md:items-end">
            <p class="md:text-right">
                <span class="block text-ui-meta text-ui-muted">Total belanja</span>
                <span class="font-display text-2xl font-semibold tabular-nums">{{ rupiah($order->total_harga) }}</span>
            </p>
            <div class="flex flex-wrap gap-2">
                @if($belumBayar)
                    <x-ui::button :href="route('pesanan.pembayaran', $order)">Bayar Sekarang</x-ui::button>
                @endif
                <x-ui::button :href="route('pesanan.lacak', $order)" :variant="$belumBayar ? 'outline' : 'primary'">
                    <span class="material-symbols-outlined text-[18px]">route</span> Lacak Pesanan
                </x-ui::button>
            </div>
        </div>
    </div>

    <ol class="mt-8 grid grid-cols-4" aria-label="Perjalanan pesanan">
        @foreach($tahap as $urut => [$label, $ikon])
            @php
                $selesai = $langkah > $urut || ($urut === 1 && $langkah === 1);
                $sekarang = $langkah === $urut || ($langkah === 0 && $urut === 1);
            @endphp
            <li class="relative flex flex-col items-center gap-2 text-center" @if($sekarang) aria-current="step" @endif>
                @if($urut > 1)
                    <span aria-hidden="true" class="absolute right-1/2 top-5 w-full border-t-2 {{ $langkah >= $urut ? 'border-ui-primary' : 'border-dashed border-ui-muted/40' }}"></span>
                @endif
                <span class="relative flex h-10 w-10 items-center justify-center rounded-full {{ $selesai ? 'bg-ui-primary text-white' : ($sekarang ? 'border-2 border-ui-primary bg-ui-card text-ui-primary' : 'border border-ui-border bg-ui-raised text-ui-muted') }}">
                    <span class="material-symbols-outlined text-[20px]">{{ $selesai ? 'check' : $ikon }}</span>
                </span>
                <span class="text-ui-small {{ $selesai || $sekarang ? 'font-bold text-ui-foreground' : 'text-ui-muted' }}">{{ $label }}</span>
            </li>
        @endforeach
    </ol>
</section>
