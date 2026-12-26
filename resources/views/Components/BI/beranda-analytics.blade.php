
@php
    $rp = fn ($n) => \App\Models\Transaction::rupiah($n);
    $maxChannel = max(1, max($channel));
    $groupLabel = ['harian' => 'per hari', 'mingguan' => 'per minggu', 'bulanan' => 'per bulan'][$group];
    $best = $events->first();
    $periodLabel = \Carbon\Carbon::parse($from)->format('d/m/Y') . ' - ' . \Carbon\Carbon::parse($to)->format('d/m/Y');

    $channelColors = [
    'Penjualan Online' => '#216586',  // Biru tua
    'Penjualan Bazar' => '#609BC5',   // Biru sedang
    'Penjualan Offline' => '#A5CBE3', // Biru muda
    ];
@endphp

<div class="flex flex-col gap-6" id="analisis-penjualan">

    <div class="bg-surface-container-lowest p-6 rounded-xl border border-surface-container">
        <h2 class="text-headline-sm">Ringkasan Penjualan &amp; Kinerja Bazar</h2>
        <p class="text-on-surface-variant">Angka diambil dari catatan Pembukuan (penjualan yang sudah lunas) untuk periode <b>{{ $periodLabel }}</b>.</p>
    </div>

    @include('Admin.bi._period', ['action' => route('admin.dashboard'), 'from' => $from, 'to' => $to, 'group' => $group, 'presets' => $presets, 'periodError' => $periodError])

    {{-- Angka utama --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-surface-container-lowest p-5 rounded-xl border border-surface-container">
            <div class="text-label-sm uppercase text-outline">Total penjualan</div>
            <div class="text-headline-sm text-primary mt-1">{{ $rp($kpi['total']) }}</div>
            <div class="text-label-sm mt-1 {{ ($kpi['growth'] ?? 0) >= 0 ? 'text-secondary' : 'text-error' }}">
                @if ($kpi['growth'] === null)
                    Belum ada data pembanding ({{ \Carbon\Carbon::parse($kpi['prev_from'])->format('d/m') }}-{{ \Carbon\Carbon::parse($kpi['prev_to'])->format('d/m') }})
                @else
                    {{ $kpi['growth'] >= 0 ? '▲ Naik' : '▼ Turun' }} {{ abs($kpi['growth']) }}% dibanding {{ $kpi['days'] }} hari sebelumnya ({{ $rp($kpi['previous_total']) }})
                @endif
            </div>
        </div>

        <div class="bg-surface-container-lowest p-5 rounded-xl border border-surface-container">
            <div class="text-label-sm uppercase text-outline">{{ $orderCount !== null ? 'Jumlah pesanan' : 'Jumlah transaksi penjualan' }}</div>
            <div class="text-headline-sm mt-1">{{ number_format($orderCount ?? $kpi['count'], 0, ',', '.') }}</div>
            <div class="text-label-sm text-outline mt-1">{{ $orderCount !== null ? 'Dari data pesanan' : 'Dari catatan Pembukuan' }}</div>
        </div>

        <div class="bg-surface-container-lowest p-5 rounded-xl border border-surface-container">
            <div class="text-label-sm uppercase text-outline">Rata-rata per transaksi</div>
            <div class="text-headline-sm mt-1">{{ $rp($kpi['average']) }}</div>
        </div>

        <div class="bg-surface-container-lowest p-5 rounded-xl border border-surface-container">
            <div class="text-label-sm uppercase text-outline">Penjualan terbanyak dari</div>
            @if ($kpi['total'] > 0)
                <div class="text-title-md mt-1">{{ array_search(max($channel), $channel) }}</div>
                <div class="text-label-sm text-outline mt-1">{{ round(max($channel) / $kpi['total'] * 100) }}% dari total penjualan</div>
            @else
                <div class="text-body-md text-on-surface-variant mt-1">Belum ada penjualan.</div>
            @endif
        </div>
    </div>

    {{-- Line chart tren penjualan --}}
    <div class="bg-surface-container-lowest p-5 rounded-xl border border-surface-container">
        <div class="text-title-md">Tren penjualan ({{ $groupLabel }})</div>
        <p class="text-label-sm text-outline mb-3">Garis naik berarti penjualan membesar. {{ $group === 'mingguan' ? 'Tanggal di bawah grafik adalah hari Senin awal minggu.' : '' }}</p>

        @if ($kpi['total'] > 0)
            <div class="h-72">
                <canvas id="trendChart"></canvas>
            </div>
        @else
            <div class="py-10 text-center text-on-surface-variant">Belum ada penjualan lunas pada periode ini.</div>
        @endif
    </div>

    {{-- Grafik penjualan dan produk --}}
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">

        {{-- Penjualan per saluran --}}
        <div class="bg-surface-container-lowest rounded-xl border border-surface-container p-5">
            <div class="text-title-md">Penjualan per saluran</div>
            <p class="text-label-sm text-outline mb-3">Perbandingan total penjualan berdasarkan saluran.</p>

            @if ($kpi['total'] > 0)
                <div class="h-80">
                    <canvas id="channelChart"></canvas>
                </div>
            @else
                <div class="py-10 text-center text-on-surface-variant">
                    Belum ada penjualan pada periode ini.
                </div>
            @endif
        </div>

        {{-- 5 produk terlaris --}}
        <div>
            @if ($topProducts !== null)
                <div class="bg-surface-container-lowest rounded-xl border border-surface-container p-5">
                    <div class="text-title-md">5 produk terlaris</div>
                    <p class="text-label-sm text-outline mb-3">Jumlah barang yang terjual untuk setiap produk.</p>

                    @if ($topProducts->isNotEmpty())
                        <div class="h-80">
                            <canvas id="productChart"></canvas>
                        </div>
                    @else
                        <div class="py-10 text-center text-on-surface-variant">
                            Belum ada penjualan produk pada periode ini.
                        </div>
                    @endif
                </div>
            @else
                @include('Admin.bi._need-data', ['title' => 'Produk terlaris', 'error' => $productError])
            @endif
        </div>
    </div>

    {{-- Perbandingan kinerja bazar --}}
    <div id="kinerja-bazar" class="bg-surface-container-lowest rounded-xl border border-surface-container overflow-x-auto">
        <div class="px-5 py-4">
            <div class="text-title-md">Perbandingan kinerja bazar</div>
            <p class="text-label-sm text-outline">Laba = total penjualan &minus; pengeluaran bazar (termasuk yang belum dibayar). Bazar dikelompokkan dari kolom "Nama bazar" di Pembukuan.</p>
        </div>

        @if ($events->isEmpty())
            <div class="px-5 pb-8 text-center text-on-surface-variant">
                Belum ada bazar yang tercatat pada periode ini. Isi kolom "Nama bazar" saat mencatat penjualan dan biaya bazar di Pembukuan.
            </div>
        @else
            @if ($best && $best->profit > 0)
                <div class="mx-5 mb-4 rounded-xl bg-secondary-container text-on-secondary-container px-4 py-3 text-label-md">
                    Bazar paling menguntungkan: <b>{{ $best->name }}</b>, laba {{ $rp($best->profit) }}.
                </div>
            @endif

            <table class="w-full text-body-md">
                <thead class="bg-surface-container-low text-label-sm uppercase text-outline">
                    <tr>
                        <th class="px-4 py-3 text-center">Bazar</th>
                        <th class="px-4 py-3 text-center">Tanggal</th>
                        <th class="px-4 py-3 text-center">Jumlah transaksi</th>
                        <th class="px-4 py-3 text-center">Total penjualan</th>
                        <th class="px-4 py-3 text-center">Pengeluaran</th>
                        <th class="px-4 py-3 text-center">Laba</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($events as $e)
                        <tr class="border-t border-surface-container">
                            <td class="px-4 py-3 text-center font-semibold">
                                {{ $e->name }}
                                <div class="text-label-sm text-outline font-normal">
                                    {{ $e->location ?: 'Lokasi belum dicatat' }}
                                </div>
                            </td>

                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                {{ \Carbon\Carbon::parse($e->start)->format('d/m/Y') }}@if ($e->end !== $e->start) &ndash; {{ \Carbon\Carbon::parse($e->end)->format('d/m/Y') }}@endif
                            </td>

                            <td class="px-4 py-3 text-center">
                                {{ number_format($e->sales_count, 0, ',', '.') }}
                            </td>

                            <td class="px-4 py-3 text-center text-secondary whitespace-nowrap">
                                {{ $rp($e->income) }}
                            </td>

                            <td class="px-4 py-3 text-center text-error whitespace-nowrap">
                                {{ $rp($e->expense) }}
                            </td>

                            <td class="px-4 py-3 text-center font-semibold whitespace-nowrap {{ $e->profit >= 0 ? 'text-secondary' : 'text-error' }}">
                                {{ $rp($e->profit) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @if ($untagged > 0)
        <div class="rounded-xl bg-tertiary-container text-on-tertiary-container px-4 py-3 text-label-md">
            Ada penjualan bazar senilai {{ $rp($untagged) }} yang belum diberi <b>Nama bazar</b>, jadi belum masuk tabel di atas. Lengkapi lewat menu Pembukuan.
        </div>
    @endif

    {{-- Chart.js --}}
    @if ($kpi['total'] > 0 || ($topProducts !== null && $topProducts->isNotEmpty()))
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
        <script>
            // Grafik tren penjualan
            @if ($kpi['total'] > 0)
                new Chart(document.getElementById('trendChart'), {
                    type: 'line',
                    data: {
                        labels: @json($trend['labels']),
                        datasets: [{
                            label: 'Penjualan',
                            data: @json($trend['values']),
                            borderColor: '#216586',
                            backgroundColor: 'rgba(106,166,202,0.25)',
                            fill: true,
                            tension: 0.3,
                            pointRadius: 3
                        }]
                    },
                    options: {
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: function (c) {
                                        return ' Rp ' + Number(c.parsed.y).toLocaleString('id-ID');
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

                // Grafik penjualan per saluran
                new Chart(document.getElementById('channelChart'), {
                    type: 'bar',
                    data: {
                        labels: ['Total Penjualan'],
                        datasets: [
                            @foreach ($channel as $name => $total)
                                {
                                    label: @json($name),
                                    data: [{{ (float) $total }}],
                                    backgroundColor: @json($channelColors[$name] ?? '#8B9BAA'),
                                    borderRadius: 3,
                                    maxBarThickness: 55
                                },
                            @endforeach
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: true,
                                position: 'top',
                                align: 'end',
                                labels: {
                                    usePointStyle: true,
                                    pointStyle: 'rect',
                                    boxWidth: 10,
                                    padding: 14,
                                    font: { size: 11 }
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function (context) {
                                        return context.dataset.label + ': Rp ' +
                                            Number(context.parsed.y).toLocaleString('id-ID');
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                grid: { display: false },
                                border: { display: false }
                            },
                            y: {
                                beginAtZero: true,
                                border: { display: false },
                                grid: { color: '#E5E7EB' },
                                ticks: {
                                    callback: function (value) {
                                        return 'Rp ' + Number(value).toLocaleString('id-ID');
                                    }
                                }
                            }
                        }
                    }
                });
            @endif

            // Grafik 5 produk terlaris
            @if ($topProducts !== null && $topProducts->isNotEmpty())
                new Chart(document.getElementById('productChart'), {
                    type: 'bar',
                    data: {
                        labels: @json($topProducts->pluck('name')->values()),
                        datasets: [{
                            label: 'Jumlah terjual',
                            data: @json($topProducts->pluck('qty')->values()),
                            backgroundColor: '#609BC5',
                            borderRadius: 4,
                            maxBarThickness: 48
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: function (context) {
                                        return Number(context.parsed.y).toLocaleString('id-ID') + ' pcs terjual';
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                grid: { display: false },
                                border: { display: false },
                                ticks: {
                                    autoSkip: false,
                                    maxRotation: 25,
                                    minRotation: 0,
                                    font: { size: 10 }
                                }
                            },
                            y: {
                                beginAtZero: true,
                                border: { display: false },
                                grid: { color: '#E5E7EB' },
                                ticks: {
                                    precision: 0,
                                    callback: function (value) {
                                        return Number(value).toLocaleString('id-ID') + ' pcs';
                                    }
                                }
                            }
                        }
                    }
                });
            @endif
        </script>
    @endif
</div>
