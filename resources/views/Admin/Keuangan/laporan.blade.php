
@extends('Admin.Keuangan.layout')
@section('title', 'Laporan Keuangan')

@section('content')
@php
    $rp = fn ($n) => \App\Models\Transaction::rupiah($n);
    $field = 'h-10 px-3 rounded-xl bg-surface-container-low text-body-md focus:outline-none focus:ring-2 focus:ring-primary-container/40';
    $periodLabel = \Carbon\Carbon::parse($from)->format('d/m/Y') . ' - ' . \Carbon\Carbon::parse($to)->format('d/m/Y');
@endphp

<div class="flex flex-col gap-6">
    <div class="bg-surface-container-lowest p-6 rounded-xl border border-surface-container">
        <h1 class="text-headline-md">Laporan Keuangan</h1>
        <p class="text-on-surface-variant">Ringkasan pemasukan, pengeluaran, dan laba untuk periode <b>{{ $periodLabel }}</b>. Hanya transaksi yang sudah <b>lunas</b> yang dihitung.</p>
    </div>

    {{-- Filter periode --}}
    <form method="GET" action="{{ route('admin.keuangan.laporan') }}"
          class="flex flex-wrap items-end gap-3 bg-surface-container-lowest p-4 rounded-xl border border-surface-container">
        <label class="flex flex-col gap-1 text-label-sm text-outline">Dari tanggal
            <input type="date" name="from" value="{{ $from }}" class="{{ $field }}">
        </label>
        <label class="flex flex-col gap-1 text-label-sm text-outline">Sampai tanggal
            <input type="date" name="to" value="{{ $to }}" class="{{ $field }}">
        </label>
        <label class="flex flex-col gap-1 text-label-sm text-outline">Ringkasan per
            <select name="group" class="{{ $field }}">
                <option value="harian" @selected($group === 'harian')>Hari</option>
                <option value="bulanan" @selected($group === 'bulanan')>Bulan</option>
            </select>
        </label>
        <button class="px-5 h-10 rounded-full bg-primary text-on-primary text-label-md hover:opacity-90">Tampilkan</button>
        <div class="flex gap-2 ml-auto">
            @foreach ($presets as $name => $p)
                <a href="{{ route('admin.keuangan.laporan', ['from' => $p['from'], 'to' => $p['to'], 'group' => $name === 'Tahun ini' ? 'bulanan' : 'harian']) }}"
                   class="px-4 h-10 inline-flex items-center rounded-full bg-surface-container text-on-surface text-label-md hover:bg-surface-container-low">{{ $name }}</a>
            @endforeach
        </div>
    </form>

    @if ($errors->any())
        <div class="rounded-xl bg-error-container text-on-error-container px-4 py-3 text-label-md">{{ $errors->first() }}</div>
    @endif

    {{-- Ringkasan --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-surface-container-lowest p-5 rounded-xl border border-surface-container">
            <div class="text-label-sm text-outline">Total pemasukan</div>
            <div class="text-headline-sm text-secondary mt-1">{{ $rp($summary['income']) }}</div>
        </div>
        <div class="bg-surface-container-lowest p-5 rounded-xl border border-surface-container">
            <div class="text-label-sm text-outline">Total pengeluaran</div>
            <div class="text-headline-sm text-error mt-1">{{ $rp($summary['expense']) }}</div>
        </div>
        <div class="bg-surface-container-lowest p-5 rounded-xl border border-surface-container">
            <div class="text-label-sm text-outline">Laba</div>
            <div class="text-headline-sm mt-1 {{ $summary['profit'] >= 0 ? 'text-secondary' : 'text-error' }}">{{ $rp($summary['profit']) }}</div>
            <div class="text-label-sm text-outline mt-1">Pemasukan &minus; Pengeluaran{{ $summary['profit'] < 0 ? ' (rugi)' : '' }}</div>
        </div>
        <div class="bg-surface-container-lowest p-5 rounded-xl border border-surface-container">
            <div class="text-label-sm text-outline">Belum lunas (belum dihitung)</div>
            <div class="text-body-md mt-1">Piutang: <strong>{{ $rp($summary['receivable']) }}</strong></div>
            <div class="text-body-md">Utang: <strong>{{ $rp($summary['payable']) }}</strong></div>
        </div>
    </div>

    {{-- Ringkasan per hari / bulan --}}
    <div class="bg-surface-container-lowest rounded-xl border border-surface-container overflow-x-auto">
        <div class="px-5 py-4 text-title-md">Ringkasan per {{ $group === 'bulanan' ? 'bulan' : 'hari' }}</div>
        <table class="w-full text-body-md">
            <thead class="bg-surface-container-low text-left text-label-sm text-outline">
                <tr>
                    <th class="px-4 py-3">Tanggal</th>
                    <th class="px-4 py-3 text-right">Pemasukan</th>
                    <th class="px-4 py-3 text-right">Pengeluaran</th>
                    <th class="px-4 py-3 text-right">Laba</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($timeline as $row)
                <tr class="border-t border-surface-container">
                    <td class="px-4 py-3 whitespace-nowrap">{{ $row['label'] }}</td>
                    <td class="px-4 py-3 text-right text-secondary">{{ $rp($row['income']) }}</td>
                    <td class="px-4 py-3 text-right text-error">{{ $rp($row['expense']) }}</td>
                    <td class="px-4 py-3 text-right font-semibold {{ $row['profit'] >= 0 ? 'text-secondary' : 'text-error' }}">{{ $rp($row['profit']) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-10 text-center text-on-surface-variant">Belum ada transaksi lunas pada periode ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>


    {{-- Per kategori: diagram batang dari data Pembukuan --}}
    @php
        $grafik = [
            ['chartPemasukan', 'Pemasukan per kategori', $incomeCats, '#2f694a'],
            ['chartPengeluaran', 'Pengeluaran per kategori', $expenseCats, '#ba1a1a'],
        ];
    @endphp
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        @foreach ($grafik as [$id, $title, $cats, $warna])
            <div class="bg-surface-container-lowest rounded-xl border border-surface-container p-5 min-w-0">
                <div class="text-title-md">{{ $title }}</div>
                <p class="text-label-sm text-outline mb-3">Arahkan kursor atau ketuk batang untuk melihat nominalnya.</p>
                @if ($cats->isNotEmpty())
                    <div class="h-80">
                        <canvas id="{{ $id }}" role="img" aria-label="{{ $title }}: {{ $cats->map(fn ($c) => $c->category . ' ' . $rp($c->total))->implode(', ') }}"></canvas>
                    </div>
                @else
                    <div class="py-10 text-center text-on-surface-variant">Belum ada data.</div>
                @endif
            </div>
        @endforeach
    </div>

    @if ($incomeCats->isNotEmpty() || $expenseCats->isNotEmpty())
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
        <script>
            (() => {
                const rupiah = (v) => 'Rp ' + Number(v).toLocaleString('id-ID');
                const gambar = (id, nama, nilai, warna) => {
                    const kanvas = document.getElementById(id);
                    if (!kanvas) return;
                    new Chart(kanvas, {
                        type: 'bar',
                        // nama kategori panjang dipecah jadi beberapa baris (maks. 14 huruf) supaya tidak miring
                        data: { labels: nama.map((n) => n.match(/.{1,14}(\s|$)|\S+/g).map((b) => b.trim())), datasets: [{ data: nilai, backgroundColor: warna, borderRadius: 4, maxBarThickness: 56 }] },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false }, tooltip: { callbacks: { label: (c) => rupiah(c.parsed.y) } } },
                            scales: {
                                x: { grid: { display: false }, ticks: { autoSkip: false, font: { size: 10 } } },
                                y: { beginAtZero: true, grid: { color: '#E5E7EB' }, ticks: { callback: rupiah, font: { size: 10 } } },
                            },
                        },
                    });
                };
                @foreach ($grafik as [$id, $title, $cats, $warna])
                    gambar(@js($id), @js($cats->pluck('category')->values()), @js($cats->pluck('total')->map(fn ($t) => (int) $t)->values()), @js($warna));
                @endforeach
            })();
        </script>
        @include('Admin.Partials.grafik-scroll')
    @endif


    {{-- Rincian transaksi: pemasukan dan pengeluaran --}}
    @foreach ([
        ['rincian-pemasukan', 'Rincian transaksi pemasukan', $incomeRows, $summary['income'], 'Total pemasukan', 'text-secondary'],
        ['rincian-pengeluaran', 'Rincian transaksi pengeluaran', $expenseRows, $summary['expense'], 'Total pengeluaran', 'text-error'],
    ] as [$anchor, $title, $list, $sum, $sumLabel, $color])
        <div id="{{ $anchor }}" class="bg-surface-container-lowest rounded-xl border border-surface-container overflow-x-auto">
            <div class="px-5 py-4">
                <div class="text-title-md">{{ $title }}</div>
                <p class="text-label-sm text-outline">Periode {{ $periodLabel }} &middot; {{ number_format($list->total(), 0, ',', '.') }} transaksi lunas</p>
            </div>
            <table class="w-full text-body-md">
                <thead class="bg-surface-container-low text-left text-label-sm text-outline">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Keterangan</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($list as $t)
                    <tr class="border-t border-surface-container">
                        <td class="px-4 py-3 whitespace-nowrap">{{ \Carbon\Carbon::parse($t->transaction_date)->format('d/m/Y') }}</td>
                        <td class="px-4 py-3">{{ $t->description ?: '-' }}</td>
                        <td class="px-4 py-3">{{ $t->category }}</td>
                        <td class="px-4 py-3 text-right font-semibold {{ $color }}">{{ $rp($t->amount) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-on-surface-variant">Tidak ada transaksi pada periode ini.</td></tr>
                @endforelse
                </tbody>
                @if ($list->total() > 0)
                    <tfoot>
                        <tr class="border-t-2 border-surface-container bg-surface-container-low">
                            <td colspan="3" class="px-4 py-3 font-semibold">{{ $sumLabel }}</td>
                            <td class="px-4 py-3 text-right font-semibold {{ $color }}">{{ $rp($sum) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
            <div class="px-4 py-3">{{ $list->links() }}</div>
        </div>
    @endforeach
</div>
@endsection
