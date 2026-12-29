<?php

namespace App\Services;

use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Perhitungan penjualan dari tabel `transactions` (pemasukan LUNAS kategori penjualan).
 * Dipakai bersama oleh Beranda (dashboard + bazar) dan Prediksi.
 */
class SalesAnalytics
{
    /**
     * Penjualan = pemasukan LUNAS pada kategori penjualan.
     * Tidak termasuk "Pemasukan Lainnya", pengeluaran, dan transaksi belum lunas.
     * $includeBazaar = false untuk menghitung penjualan reguler saja (tanpa bazar).
     */
    public function salesQuery(string $from, string $to, bool $includeBazaar = true): Builder
    {
        $categories = $includeBazaar
            ? Transaction::SALES_CATEGORIES
            : array_values(array_diff(Transaction::SALES_CATEGORIES, [Transaction::BAZAAR_SALES_CATEGORY]));

        return Transaction::query()
            ->where('type', Transaction::TYPE_INCOME)
            ->where('payment_status', Transaction::STATUS_PAID)
            ->whereIn('category', $categories)
            ->whereBetween('transaction_date', [$from, $to]);
    }

    /** KPI periode ini dibanding periode sebelumnya yang panjangnya sama. */
    public function kpi(string $from, string $to): array
    {
        $current = $this->totals($from, $to);

        $days     = (int) abs(Carbon::parse($from)->diffInDays(Carbon::parse($to))) + 1;
        $prevTo   = Carbon::parse($from)->subDay()->toDateString();
        $prevFrom = Carbon::parse($from)->subDays($days)->toDateString();
        $previous = $this->totals($prevFrom, $prevTo);

        $growth = $previous['total'] > 0
            ? round(($current['total'] - $previous['total']) / $previous['total'] * 100, 1)
            : null;

        return $current + [
            'previous_total' => $previous['total'],
            'growth'         => $growth,
            'prev_from'      => $prevFrom,
            'prev_to'        => $prevTo,
            'days'           => $days,
        ];
    }

    private function totals(string $from, string $to): array
    {
        $row = $this->salesQuery($from, $to)->toBase()
            ->selectRaw('COALESCE(SUM(amount), 0) AS total, COUNT(*) AS trx')
            ->first();

        $total = (int) $row->total;
        $count = (int) $row->trx;

        return [
            'total'   => $total,
            'count'   => $count,
            'average' => $count > 0 ? intdiv($total, $count) : 0,
        ];
    }

    /**
     * Tren penjualan untuk Line Chart. Hari/minggu/bulan tanpa penjualan diisi 0.
     * $group: harian | mingguan (mulai Senin) | bulanan
     * @return array{labels:array,values:array}
     */
    public function trend(string $from, string $to, string $group = 'harian'): array
    {
        $byDate = $this->salesQuery($from, $to)->toBase()
            ->selectRaw('transaction_date AS d, SUM(amount) AS total')
            ->groupBy('transaction_date')
            ->get()
            ->mapWithKeys(fn ($r) => [substr((string) $r->d, 0, 10) => (int) $r->total]);

        $labels = [];
        $values = [];

        if ($group === 'bulanan') {
            $sums = [];
            foreach ($byDate as $d => $t) {
                $k = substr($d, 0, 7);
                $sums[$k] = ($sums[$k] ?? 0) + $t;
            }
            $cursor = Carbon::parse($from)->startOfMonth();
            $end    = Carbon::parse($to)->startOfMonth();
            while ($cursor <= $end) {
                $labels[] = $cursor->copy()->locale('id')->translatedFormat('M Y');
                $values[] = $sums[$cursor->format('Y-m')] ?? 0;
                $cursor->addMonth();
            }
        } elseif ($group === 'mingguan') {
            $sums = [];
            foreach ($byDate as $d => $t) {
                $k = Carbon::parse($d)->startOfWeek(Carbon::MONDAY)->toDateString();
                $sums[$k] = ($sums[$k] ?? 0) + $t;
            }
            $cursor = Carbon::parse($from)->startOfWeek(Carbon::MONDAY);
            $end    = Carbon::parse($to)->startOfWeek(Carbon::MONDAY);
            while ($cursor <= $end) {
                $labels[] = $cursor->copy()->locale('id')->translatedFormat('d M');
                $values[] = $sums[$cursor->toDateString()] ?? 0;
                $cursor->addWeek();
            }
        } else {
            $cursor = Carbon::parse($from);
            $end    = Carbon::parse($to);
            while ($cursor <= $end) {
                $labels[] = $cursor->copy()->locale('id')->translatedFormat('d M');
                $values[] = $byDate[$cursor->toDateString()] ?? 0;
                $cursor->addDay();
            }
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /** Penjualan per saluran: online, bazar, offline. @return array<string,int> */
    public function byChannel(string $from, string $to): array
    {
        $sums = $this->salesQuery($from, $to)->toBase()
            ->selectRaw('category, SUM(amount) AS total')
            ->groupBy('category')
            ->get()
            ->mapWithKeys(fn ($r) => [$r->category => (int) $r->total]);

        $out = [];
        foreach (Transaction::SALES_CATEGORIES as $category) {
            $out[$category] = $sums[$category] ?? 0;
        }

        return $out;
    }

    /**
     * Kinerja tiap bazar (dikelompokkan dari kolom "Nama bazar" di Pembukuan).
     * - income  : total penjualan bazar (lunas)
     * - expense : seluruh pengeluaran bazar, termasuk yang belum dibayar (biaya tetap terjadi)
     * - profit  : LABA = income - expense
     * - sales_count : jumlah transaksi penjualan (lunas)
     */
    public function bazaarPerformance(string $from, string $to): Collection
    {
        return Transaction::query()
            ->whereNotNull('event_name')
            ->where('event_name', '!=', '')
            ->whereBetween('transaction_date', [$from, $to])
            ->toBase()
            ->selectRaw("
                event_name,
                MAX(event_location) AS location,
                COALESCE(MIN(CASE WHEN type = 'income' AND payment_status = 'lunas' THEN transaction_date END), MIN(transaction_date)) AS start_date,
                COALESCE(MAX(CASE WHEN type = 'income' AND payment_status = 'lunas' THEN transaction_date END), MAX(transaction_date)) AS end_date,
                SUM(CASE WHEN type = 'income' AND payment_status = 'lunas' THEN 1 ELSE 0 END) AS sales_count,
                COALESCE(SUM(CASE WHEN type = 'income' AND payment_status = 'lunas' THEN amount ELSE 0 END), 0) AS income,
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS expense
            ")
            ->groupBy('event_name')
            ->get()
            ->map(function ($r) {
                $income  = (int) $r->income;
                $expense = (int) $r->expense;

                return (object) [
                    'name'        => $r->event_name,
                    'location'    => $r->location,
                    'start'       => substr((string) $r->start_date, 0, 10),
                    'end'         => substr((string) $r->end_date, 0, 10),
                    'sales_count' => (int) $r->sales_count,
                    'income'      => $income,
                    'expense'     => $expense,
                    'profit'      => $income - $expense,
                ];
            })
            ->sortByDesc('profit')
            ->values();
    }

    /** Penjualan bazar yang belum diberi nama bazar (tidak masuk tabel per bazar). */
    public function untaggedBazaarSales(string $from, string $to): int
    {
        return (int) $this->salesQuery($from, $to)
            ->where('category', Transaction::BAZAAR_SALES_CATEGORY)
            ->where(fn ($q) => $q->whereNull('event_name')->orWhere('event_name', ''))
            ->sum('amount');
    }
}