
@extends('Admin.keuangan.layout')
@section('title', 'Prediksi Penjualan & Stok')

@section('content')
@php
    $rp = fn ($n) => \App\Models\Transaction::rupiah($n);
    $field = 'h-10 px-3 rounded-xl bg-surface-container-low text-body-md focus:outline-none focus:ring-2 focus:ring-primary-container/40';
    $d = fn ($date) => \Carbon\Carbon::parse($date)->format('d/m/Y');
@endphp

<div class="flex flex-col gap-6">

    {{-- HEADER --}}
    <div class="bg-surface-container-lowest p-6 rounded-xl border border-surface-container">
        <h1 class="text-headline-md">Prediksi Penjualan &amp; Stok</h1>
        <p class="text-on-surface-variant">
            Halaman ini memperkirakan total penjualan toko beberapa minggu ke depan
            dan stok yang perlu disiapkan untuk bazar berikutnya. Semua berdasarkan
            riwayat penjualan yang sudah dicatat. Hasilnya merupakan <b>perkiraan</b>,
            bukan angka pasti.
        </p>
    </div>

    {{-- FILTER PENJUALAN --}}
    <form method="GET" action="{{ route('admin.bi.forecast') }}"
        class="flex flex-wrap items-end gap-3 bg-surface-container-lowest p-4 rounded-xl border border-surface-container">

        <label class="flex flex-col gap-1 text-label-sm text-outline uppercase">
            Penjualan bazar
            <select name="bazar_ikut" class="{{ $field }}">
                <option value="1" @selected($includeBazaar)>
                    Ikut dihitung (total keseluruhan)
                </option>
                <option value="0" @selected(! $includeBazaar)>
                    Tidak ikut (online dan offline saja)
                </option>
            </select>
        </label>

        @if (request('lokasi'))
            <input type="hidden" name="lokasi" value="{{ request('lokasi') }}">
        @endif

        @if (request('hari'))
            <input type="hidden" name="hari" value="{{ request('hari') }}">
        @endif

        <button class="px-5 h-10 rounded-full bg-primary text-on-primary text-label-md hover:opacity-90">
            Tampilkan
        </button>
    </form>

    @if ($errors->any())
        <div class="rounded-xl bg-error-container text-on-error-container px-4 py-3 text-label-md">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- BAGIAN 1: PREDIKSI TOTAL PENJUALAN --}}
    <div class="bg-surface-container-low border border-surface-container rounded-xl p-5">
        <div class="text-title-md mb-2">Data yang dipakai untuk memprediksi</div>

        <ul class="list-disc pl-5 text-body-md text-on-surface-variant">
            <li>
                <b>Jenis data:</b>
                penjualan yang sudah lunas dari
                {{ $includeBazaar
                    ? 'penjualan online, bazar, dan offline'
                    : 'penjualan online dan offline (tanpa bazar)' }}.
                Pemasukan lain, pengeluaran, dan transaksi belum lunas tidak dipakai.
            </li>

            @if ($history['count'] > 0)
                <li>
                    <b>Periode:</b>
                    {{ $d($history['from']) }} sampai {{ $d($history['to']) }}
                    ({{ $history['count'] }} minggu penuh, sekitar
                    {{ number_format($history['count'] / 4.345, 1, ',', '.') }} bulan).
                </li>

                <li>
                    <b>Jumlah transaksi:</b>
                    {{ number_format($history['transactions'], 0, ',', '.') }}
                    transaksi, total {{ $rp($history['total']) }}.
                </li>
            @else
                <li>
                    <b>Periode:</b>
                    belum ada penjualan lunas pada 12 minggu penuh terakhir.
                </li>
            @endif

            <li>
                Data yang digunakan paling banyak 12 minggu penuh terakhir
                (sekitar 3 bulan). Minggu yang sedang berjalan tidak digunakan
                karena datanya belum lengkap. Minggu tanpa transaksi setelah
                penjualan pertama tetap dihitung dalam periode pengamatan.
            </li>
        </ul>
    </div>

    @if (! $enough)
        <div class="bg-surface-container-lowest rounded-xl border border-surface-container p-8 text-center text-on-surface-variant">
            <div class="text-title-md text-on-surface mb-1">
                Data belum cukup untuk membuat prediksi
            </div>

            Dibutuhkan minimal <b>{{ $minWeeks }} minggu penuh</b>
            dalam periode pengamatan. Saat ini tersedia
            <b>{{ $history['count'] }} minggu</b>.

            Prediksi tidak ditampilkan supaya tidak menyesatkan.
            Teruslah mencatat penjualan di Pembukuan.
        </div>
    @else
        @php
            $trend = $result['trend'];

            $conf = [
                'cukup' => 'Cukup baik: data sekitar 3 bulan.',
                'terbatas' => 'Terbatas: data kurang dari 3 bulan, anggap sebagai gambaran kasar.',
                'sangat_terbatas' => 'Sangat terbatas: data baru sebentar, hanya perkiraan 2 minggu yang ditampilkan.'
            ][$result['confidence']];
        @endphp

        <div class="text-label-md text-on-surface-variant">
            Tingkat kecukupan data: {{ $conf }}
        </div>

        {{-- HASIL PREDIKSI --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach ([2, 4] as $h)
                @php
                    $x = $result['horizons'][$h];
                @endphp

                <div class="bg-surface-container-lowest p-6 rounded-xl border border-surface-container">
                    <div class="text-label-sm uppercase text-outline">
                        {{ $h }} minggu ke depan
                    </div>

                    <div class="text-label-sm text-outline">
                        {{ $periods[$h] }}
                    </div>

                    @if ($x)
                        <div class="text-label-sm text-on-surface-variant mt-3">
                            Perkiraan total penjualan
                        </div>

                        <div class="text-headline-md text-primary">
                            {{ $rp($x['total']) }}
                        </div>

                        @if ($x['low'] !== null)
                            <div class="text-body-md mt-1">
                                Kemungkinan antara
                                <b>{{ $rp($x['low']) }}</b> dan
                                <b>{{ $rp($x['high']) }}</b>
                            </div>
                        @endif

                        <div class="text-label-sm text-outline mt-2">
                            Sekitar {{ $rp($x['per_week']) }} per minggu
                        </div>
                    @else
                        <div class="mt-3 text-on-surface-variant">
                            Belum bisa diperkirakan. Butuh minimal
                            {{ $h * 2 }} minggu data, baru ada
                            {{ $history['count'] }} minggu.
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- TREN PENJUALAN --}}
        <div class="bg-surface-container-lowest p-5 rounded-xl border border-surface-container">
            <div class="flex items-center gap-3">
                <span class="px-3 py-1 rounded-full text-label-md
                    {{ $trend['direction'] === 'naik'
                        ? 'bg-secondary-container text-on-secondary-container'
                        : ($trend['direction'] === 'turun'
                            ? 'bg-error-container text-on-error-container'
                            : 'bg-surface-container text-on-surface') }}">

                    @if ($trend['direction'] === 'naik')
                        ▲ Cenderung naik
                    @elseif ($trend['direction'] === 'turun')
                        ▼ Cenderung turun
                    @elseif ($trend['direction'] === 'stabil')
                        ▬ Cenderung stabil
                    @else
                        Tren belum bisa dinilai
                    @endif
                </span>

                <span class="text-title-md">Arah penjualan</span>
            </div>

            <p class="mt-2 text-body-md text-on-surface-variant">
                @if ($trend['direction'] === null)
                    Tren butuh minimal {{ $result['recent_weeks'] * 2 }}
                    minggu data untuk dibandingkan.

                @elseif ($trend['direction'] === 'stabil')
                    Rata-rata penjualan {{ $result['recent_weeks'] }}
                    minggu terakhir ({{ $rp($trend['recent_avg']) }} per minggu)
                    hampir sama dengan {{ $result['recent_weeks'] }}
                    minggu sebelumnya ({{ $rp($trend['previous_avg']) }}),
                    perbedaannya hanya {{ abs($trend['percent']) }}%.

                @else
                    Rata-rata penjualan {{ $result['recent_weeks'] }}
                    minggu terakhir ({{ $rp($trend['recent_avg']) }} per minggu)
                    {{ $trend['direction'] === 'naik' ? 'lebih tinggi' : 'lebih rendah' }}
                    {{ abs($trend['percent']) }}% dibanding
                    {{ $result['recent_weeks'] }} minggu sebelumnya
                    ({{ $rp($trend['previous_avg']) }}).
                @endif
            </p>
        </div>

        {{-- GRAFIK --}}
        <div class="bg-surface-container-lowest p-5 rounded-xl border border-surface-container">
            <div class="text-title-md">
                Grafik penjualan per minggu dan perkiraannya
            </div>

            <p class="text-label-sm text-outline mb-3">
                Garis biru = penjualan sebenarnya. Garis putus-putus =
                perkiraan per minggu. Tanggal di bawah grafik adalah
                hari Senin awal minggu.
            </p>

            <div class="h-80">
                <canvas id="forecastChart"></canvas>
            </div>
        </div>

        {{-- CARA MENGHITUNG --}}
        <div class="bg-surface-container-low border border-surface-container rounded-xl p-5 text-body-md text-on-surface-variant">
            <div class="text-title-md text-on-surface mb-2">
                Cara menghitung
            </div>

            <ul class="list-disc pl-5">
                <li>
                    Metode yang digunakan adalah <b>Moving Average</b>,
                    yaitu rata-rata penjualan {{ $result['recent_weeks'] }}
                    minggu terakhir sebesar
                    <b>{{ $rp($result['per_week']) }}</b> per minggu.
                    Hasilnya dikalikan dengan periode prediksi 2 atau 4 minggu.
                </li>

                <li>
                    @if ($result['error'] === null)
                        Ketepatan belum bisa dinilai karena data masih sedikit,
                        jadi kisaran angka belum ditampilkan.
                    @else
                        Jika cara ini dipakai menebak minggu-minggu sebelumnya,
                        rata-rata meleset sekitar
                        <b>{{ $result['error'] }}%</b>.
                        Kisaran di atas memakai angka tersebut
                        (paling besar 50%).

                        @if ($result['error'] > 30)
                            Penjualan cukup berfluktuasi dari minggu ke minggu,
                            jadi anggap angka ini sebagai gambaran kasar.
                        @endif
                    @endif
                </li>

                <li>
                    Perkiraan tidak otomatis naik atau turun mengikuti tren.
                    Metode ini menggunakan rata-rata penjualan historis
                    sebagai dasar perkiraan.
                </li>
            </ul>
        </div>

        {{-- PERKIRAAN DANA BELANJA STOK --}}
        <div class="bg-surface-container-lowest rounded-xl border border-surface-container p-5">
            <div class="text-title-md mb-2">
                Perkiraan dana belanja stok
                ({{ $result['max_horizon'] }} minggu ke depan)
            </div>

            @if ($budget['ratio'] !== null)
                <div class="text-headline-sm text-primary">
                    {{ $rp($budget['budget']) }}
                </div>

                <p class="text-on-surface-variant mt-2">
                    Pada {{ $history['count'] }} minggu terakhir,
                    belanja stok {{ $rp($budget['purchases']) }}
                    adalah <b>{{ $budget['ratio'] }}%</b> dari penjualan
                    {{ $rp($budget['sales']) }}.

                    Persentase tersebut dikalikan perkiraan penjualan
                    {{ $result['max_horizon'] }} minggu
                    ({{ $rp($result['horizons'][$result['max_horizon']]['total']) }}).
                </p>

                <p class="text-label-sm text-outline mt-2">
                    Dihitung dari catatan Pembukuan kategori Pembelian
                    Stok / Barang. Ini merupakan panduan dana,
                    bukan jumlah barang yang harus dibeli.
                </p>
            @else
                <p class="text-on-surface-variant">
                    Belum bisa dihitung karena belum ada penjualan
                    pada periode data.
                </p>
            @endif
        </div>
    @endif

    {{-- BAGIAN 2: STOK UNTUK BAZAR BERIKUTNYA --}}
    <div class="bg-surface-container-lowest p-6 rounded-xl border border-surface-container">
        <h2 class="text-headline-sm">
            Perkiraan stok untuk bazar berikutnya
        </h2>

        <p class="text-on-surface-variant">
            Dihitung dari penjualan bazar-bazar sebelumnya,
            terutama yang di lokasi yang sama.
        </p>
    </div>

    {{-- FILTER LOKASI DAN DURASI BAZAR --}}
    <form method="GET" action="{{ route('admin.bi.forecast') }}"
        class="flex flex-wrap items-end gap-3 bg-surface-container-lowest p-4 rounded-xl border border-surface-container">

        <input type="hidden" name="bazar_ikut" value="{{ $includeBazaar ? '1' : '0' }}">

        <label class="flex flex-col gap-1 text-label-sm text-outline uppercase">
            Lokasi bazar berikutnya

            <select name="lokasi" class="{{ $field }}">
                <option value="semua" @selected($selected === 'semua')>
                    Semua lokasi
                </option>

                @foreach ($locations as $loc)
                    <option value="{{ $loc }}" @selected($selected === $loc)>
                        {{ $loc }}
                    </option>
                @endforeach
            </select>
        </label>

        <label class="flex flex-col gap-1 text-label-sm text-outline uppercase">
            Lama bazar (hari)

            <input type="number" name="hari" min="1" max="14"
                value="{{ $days }}" class="{{ $field }} w-28">
        </label>

        <button class="px-5 h-10 rounded-full bg-primary text-on-primary text-label-md hover:opacity-90">
            Hitung stok
        </button>
    </form>

    @if (! $estimate['ok'])
        <div class="bg-surface-container-lowest rounded-xl border border-surface-container p-8 text-center text-on-surface-variant">
            <div class="text-title-md text-on-surface mb-1">
                Data bazar belum cukup untuk membuat perkiraan
            </div>

            Baru ada <b>{{ $estimate['count'] }} bazar</b>
            {{ $selected !== 'semua' ? ' di lokasi ' . $selected : '' }}
            yang tercatat penjualannya.

            Dibutuhkan minimal <b>{{ $estimate['min'] }} bazar</b>.
            Perkiraan tidak dibuat tanpa dasar yang cukup.

            @if ($selected !== 'semua' && $allCount >= $estimate['min'])
                <div class="mt-2">
                    Anda bisa memilih <b>Semua lokasi</b> untuk memakai
                    {{ $allCount }} bazar dari semua tempat
                    (kurang tepat jika lokasinya berbeda).
                </div>
            @endif
        </div>
    @else
        {{-- HASIL ESTIMASI STOK --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

            {{-- PERKIRAAN PENJUALAN --}}
            <div class="bg-surface-container-lowest p-5 rounded-xl border border-surface-container">
                <div class="text-label-sm uppercase text-outline">
                    Perkiraan penjualan
                </div>

                <div class="text-headline-sm text-primary mt-1">
                    {{ $rp($estimate['expected_sales']) }}
                </div>

                <div class="text-label-sm text-outline mt-1">
                    untuk bazar {{ $estimate['days'] }} hari
                </div>
            </div>

            {{-- TARGET PENJUALAN --}}
            <div class="bg-surface-container-lowest p-5 rounded-xl border border-surface-container">
                <div class="text-label-sm uppercase text-outline">
                    Target penjualan termasuk cadangan
                </div>

                <div class="text-headline-sm text-secondary mt-1">
                    {{ $rp($estimate['target_sales']) }}
                </div>

                <div class="text-label-sm text-outline mt-1">
                    sudah termasuk cadangan {{ $estimate['safety'] }}%
                </div>
            </div>

            {{-- ESTIMASI JUMLAH BARANG --}}
            <div class="bg-surface-container-lowest p-5 rounded-xl border border-surface-container">
                <div class="text-label-sm uppercase text-outline">
                    Estimasi total barang yang perlu disiapkan
                </div>

                @if ($estimate['target_pcs'] !== null)
                    <div class="text-headline-sm text-secondary mt-1">
                        {{ number_format($estimate['target_pcs'], 0, ',', '.') }} pcs
                    </div>

                    <div class="text-label-sm text-outline mt-1">
                        Perkiraan terjual
                        {{ number_format($estimate['expected_pcs'], 0, ',', '.') }} pcs
                        + cadangan {{ $estimate['safety'] }}%
                    </div>
                @else
                    <div class="text-body-md text-on-surface-variant mt-1">
                        Belum bisa dihitung. Jumlah barang terjual baru tercatat di
                        {{ $estimate['pcs_events'] }} bazar (butuh minimal 2).
                        Isi kolom "Jumlah barang terjual" di Pembukuan.
                    </div>
                @endif

                <p class="text-label-sm text-outline mt-2">
                    Estimasi berdasarkan total jumlah barang terjual pada bazar sebelumnya,
                    bukan prediksi stok untuk masing-masing produk.
                </p>
            </div>
        </div>

        {{-- DASAR PERHITUNGAN --}}
        <div class="bg-surface-container-low border border-surface-container rounded-xl p-5 text-body-md text-on-surface-variant">
            <div class="text-title-md text-on-surface mb-2">
                Dasar perhitungan
            </div>

            <ul class="list-disc pl-5">
                <li>
                    Memakai <b>{{ $estimate['count'] }} bazar sebelumnya</b>
                    {{ $selected !== 'semua'
                        ? ' di ' . $selected
                        : ' (semua lokasi)' }},
                    total {{ $estimate['total_days'] }} hari bazar.
                </li>

                <li>
                    Rata-rata penjualan per hari bazar:
                    <b>{{ $rp($estimate['sales_per_day']) }}</b>
                    x {{ $estimate['days'] }} hari =
                    {{ $rp($estimate['expected_sales']) }}.
                </li>

                @if ($estimate['pcs_per_day'] !== null)
                    <li>
                        Rata-rata barang terjual per hari bazar:
                        <b>{{ str_replace('.', ',', $estimate['pcs_per_day']) }} pcs</b>
                        (dari {{ $estimate['pcs_events'] }} bazar yang mencatat
                        jumlah barang) x {{ $estimate['days'] }} hari =
                        {{ number_format($estimate['expected_pcs'], 0, ',', '.') }} pcs.
                    </li>
                @endif

                <li>
                    Ditambah cadangan {{ $estimate['safety'] }}%
                    agar stok tidak habis di tengah bazar.
                </li>
            </ul>
        </div>
    @endif

    {{-- RIWAYAT BAZAR SEBELUMNYA --}}
    <div class="bg-surface-container-lowest rounded-xl border border-surface-container overflow-x-auto">
        <div class="px-5 py-4 text-title-md">
            Bazar sebelumnya{{ $selected !== 'semua' ? ' di ' . $selected : '' }}
        </div>

        <table class="w-full text-body-md">
            <thead class="bg-surface-container-low text-left text-label-sm uppercase text-outline">
                <tr>
                    <th class="px-4 py-3">Bazar</th>
                    <th class="px-4 py-3">Lokasi</th>
                    <th class="px-4 py-3">Rentang tanggal transaksi</th>
                    <th class="px-4 py-3 text-right">Lama (hari)</th>
                    <th class="px-4 py-3 text-right">Penjualan</th>
                    <th class="px-4 py-3 text-right">Barang terjual</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($events as $e)
                    <tr class="border-t border-surface-container">
                        <td class="px-4 py-3 font-semibold">
                            {{ $e->name }}
                        </td>

                        <td class="px-4 py-3">
                            {{ $e->location ?: '-' }}
                        </td>

                        <td class="px-4 py-3 whitespace-nowrap">
                            {{ $d($e->start) }}

                            @if ($e->end !== $e->start)
                                &ndash; {{ $d($e->end) }}
                            @endif
                        </td>

                        <td class="px-4 py-3 text-right">
                            {{ $e->days }}
                        </td>

                        <td class="px-4 py-3 text-right">
                            {{ $rp($e->sales) }}
                        </td>

                        <td class="px-4 py-3 text-right">
                            {{ $e->pcs !== null
                                ? number_format($e->pcs, 0, ',', '.') . ' pcs'
                                : 'Belum dicatat' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-on-surface-variant">
                            Belum ada bazar dengan penjualan lunas.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <p class="px-5 pb-4 text-label-sm text-outline">
            Catatan: Rentang tanggal dan lama bazar dihitung berdasarkan tanggal
            transaksi penjualan yang tercatat, bukan tanggal resmi penyelenggaraan
            acara. Pastikan setiap penyelenggaraan bazar menggunakan nama event
            yang berbeda.
        </p>
    </div>
</div>

{{-- GRAFIK PREDIKSI --}}
@if ($enough)
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

    <script>
        new Chart(document.getElementById('forecastChart'), {
            type: 'line',
            data: {
                labels: @json($chart['labels']),
                datasets: [
                    {
                        label: 'Penjualan sebenarnya',
                        data: @json($chart['history']),
                        borderColor: '#216586',
                        backgroundColor: 'rgba(106,166,202,0.2)',
                        fill: true,
                        tension: 0.25,
                        pointRadius: 3
                    },
                    {
                        label: 'Perkiraan',
                        data: @json($chart['forecast']),
                        borderColor: '#d18f75',
                        borderDash: [6, 4],
                        tension: 0,
                        pointRadius: 4
                    }
                ]
            },
            options: {
                maintainAspectRatio: false,
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function (c) {
                                return ' ' + c.dataset.label + ': Rp ' +
                                    Number(c.parsed.y).toLocaleString('id-ID');
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function (v) {
                                return 'Rp ' + Number(v).toLocaleString('id-ID');
                            }
                        }
                    }
                }
            }
        });
    </script>
@endif
@endsection
