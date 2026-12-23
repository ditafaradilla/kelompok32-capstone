<?php

namespace App\Services;

use App\Models\Transaction;
use Carbon\Carbon;

/**
 * Prediksi total penjualan mingguan (bukan per produk).
 *
 * Data latihan:
 * - Menggunakan maksimal 12 minggu penuh terakhir (Senin–Minggu).
 * - Minggu berjalan tidak digunakan karena datanya belum lengkap.
 * - Minggu tanpa transaksi setelah minggu pertama yang memiliki penjualan
 *   tetap dihitung sebagai minggu dalam periode pengamatan.
 *
 * Metode:
 * - Prediksi per minggu menggunakan rata-rata penjualan 4 minggu terakhir.
 * - Prediksi 2 minggu membutuhkan minimal 4 minggu data.
 * - Prediksi 4 minggu membutuhkan minimal 8 minggu data.
 * - Tren membandingkan rata-rata 4 minggu terakhir dengan 4 minggu sebelumnya.
 */

class SalesForecast
{
    public const WINDOW_WEEKS = 12;    // sekitar 3 bulan data
    public const RECENT_WEEKS = 4;
    public const MIN_WEEKS    = 4;     // syarat paling kecil (untuk perkiraan 2 minggu)
    public const HORIZONS     = [2, 4];
    public const TREND_LIMIT  = 10.0;  // perubahan di atas 10% dianggap naik / turun

    public function __construct(private SalesAnalytics $analytics)
    {
    }

    /**
     * Riwayat penjualan per minggu penuh. Minggu kosong SEBELUM penjualan pertama dibuang.
     * $includeBazaar = false: hanya penjualan reguler (online + offline).
     */
    public function weeklyHistory(int $weeks, bool $includeBazaar = true): array
    {
        $lastWeekStart = now()->startOfWeek(Carbon::MONDAY)->subWeek();
        $lastEnd       = $lastWeekStart->copy()->endOfWeek(Carbon::SUNDAY);
        $firstStart    = $lastWeekStart->copy()->subWeeks($weeks - 1);

        $query = $this->analytics->salesQuery($firstStart->toDateString(), $lastEnd->toDateString(), $includeBazaar);

        $rows = (clone $query)->toBase()
            ->selectRaw('transaction_date AS d, SUM(amount) AS total')
            ->groupBy('transaction_date')
            ->get();

        $totals = [];
        for ($d = $firstStart->copy(); $d <= $lastWeekStart; $d->addWeek()) {
            $totals[$d->toDateString()] = 0;
        }
        foreach ($rows as $row) {
            $key = Carbon::parse(substr((string) $row->d, 0, 10))->startOfWeek(Carbon::MONDAY)->toDateString();
            if (isset($totals[$key])) {
                $totals[$key] += (int) $row->total;
            }
        }

        $keys   = array_keys($totals);
        $values = array_values($totals);

        $skip = 0;
        while ($skip < count($values) && $values[$skip] === 0) {
            $skip++;
        }
        $keys   = array_slice($keys, $skip);
        $values = array_slice($values, $skip);

        return [
            'keys'         => $keys,
            'values'       => $values,
            'labels'       => array_map(fn ($k) => Carbon::parse($k)->locale('id')->translatedFormat('d M'), $keys),
            'count'        => count($values),
            'from'         => $keys[0] ?? null,
            'to'           => $lastEnd->toDateString(),
            'transactions' => count($values) > 0 ? (clone $query)->count() : 0,
            'total'        => array_sum($values),
        ];
    }

    /** Perkiraan 2 dan 4 minggu ke depan, tren, dan tingkat kesalahan. */
    public function build(array $history): array
    {
        $values  = $history['values'];
        $n       = count($values);
        $recentN = min(self::RECENT_WEEKS, $n);
        $perWeek = (int) round(array_sum(array_slice($values, -$recentN)) / $recentN);

        $mape   = $this->backtestMape($values, $recentN);
        $margin = $mape !== null ? min($mape, 50.0) : null;   // kisaran maksimal +/- 50%

        $horizons = [];
        foreach (self::HORIZONS as $h) {
            if ($n < 2 * $h) {
                $horizons[$h] = null;   // data belum cukup untuk horizon ini
                continue;
            }
            $total = $perWeek * $h;
            $horizons[$h] = [
                'weeks'    => $h,
                'total'    => $total,
                'per_week' => $perWeek,
                'low'      => $margin !== null ? (int) round($total * (1 - $margin / 100)) : null,
                'high'     => $margin !== null ? (int) round($total * (1 + $margin / 100)) : null,
            ];
        }

        return [
            'per_week'     => $perWeek,
            'recent_weeks' => $recentN,
            'trend'        => $this->trend($values, $recentN),
            'error'        => $mape,
            'margin'       => $margin,
            'horizons'     => $horizons,
            'max_horizon'  => collect($horizons)->filter()->keys()->max(),
            'confidence'   => $n >= 12 ? 'cukup' : ($n >= 8 ? 'terbatas' : 'sangat_terbatas'),
        ];
    }

    /** Tren: rata-rata N minggu terakhir dibanding N minggu sebelumnya. */
    private function trend(array $values, int $recentN): array
    {
        $n         = count($values);
        $recentAvg = array_sum(array_slice($values, -$recentN)) / $recentN;
        $empty     = ['direction' => null, 'percent' => null, 'recent_avg' => (int) round($recentAvg), 'previous_avg' => null];

        if ($n < 2 * $recentN) {
            return $empty;
        }

        $previousAvg = array_sum(array_slice($values, -2 * $recentN, $recentN)) / $recentN;
        if ($previousAvg <= 0) {
            return $empty;
        }

        $percent   = round(($recentAvg - $previousAvg) / $previousAvg * 100, 1);
        $direction = $percent > self::TREND_LIMIT ? 'naik' : ($percent < -self::TREND_LIMIT ? 'turun' : 'stabil');

        return [
            'direction'    => $direction,
            'percent'      => $percent,
            'recent_avg'   => (int) round($recentAvg),
            'previous_avg' => (int) round($previousAvg),
        ];
    }

    /** Seberapa meleset cara ini bila dipakai menebak tiap minggu pada data lalu (persen). */
    public function backtestMape(array $series, int $window): ?float
    {
        $errors = [];
        for ($i = $window; $i < count($series); $i++) {
            if ($series[$i] > 0) {
                $pred     = array_sum(array_slice($series, $i - $window, $window)) / $window;
                $errors[] = abs($series[$i] - $pred) / $series[$i];
            }
        }

        return $errors ? round(array_sum($errors) / count($errors) * 100, 1) : null;
    }

    /**
     * Perkiraan dana belanja stok = rasio (pembelian stok / penjualan) pada riwayat x perkiraan penjualan.
     * Memakai data Pembukuan saja.
     */
    public function stockBudget(array $history, int $forecastSales): array
    {
        $sales = (int) $history['total'];
        $purchases = (int) Transaction::query()
            ->where('type', Transaction::TYPE_EXPENSE)
            ->where('category', Transaction::STOCK_PURCHASE_CATEGORY)
            ->whereBetween('transaction_date', [$history['from'], $history['to']])
            ->sum('amount');

        $ratio = $sales > 0 ? $purchases / $sales : null;

        return [
            'sales'     => $sales,
            'purchases' => $purchases,
            'ratio'     => $ratio !== null ? round($ratio * 100, 1) : null,
            'budget'    => $ratio !== null ? (int) round($ratio * $forecastSales) : null,
        ];
    }
}