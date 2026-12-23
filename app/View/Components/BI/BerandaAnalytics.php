<?php

namespace App\View\Components\Bi;

use App\Services\ProductSalesRepository;
use App\Services\SalesAnalytics;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\Component;

/**
 * Dashboard Penjualan + Analisis Bazar untuk halaman Beranda Admin.
 * Pemakaian di Blade: <x-bi.beranda-analytics />
 * Hanya tampil untuk admin (Beranda lama belum dilindungi middleware admin).
 */
class BerandaAnalytics extends Component
{
    public function shouldRender(): bool
    {
        return auth()->check() && auth()->user()->role === 'admin';
    }

    public function render(): View
    {
        $analytics = app(SalesAnalytics::class);
        $products  = app(ProductSalesRepository::class);

        [$from, $to, $periodError] = $this->period();

        $days  = (int) abs(Carbon::parse($from)->diffInDays(Carbon::parse($to))) + 1;
        $group = in_array(request('group'), ['harian', 'mingguan', 'bulanan'], true)
            ? request('group')
            : ($days <= 45 ? 'harian' : ($days <= 200 ? 'mingguan' : 'bulanan'));

        $topProducts  = null;
        $orderCount   = null;
        $productError = null;

        if ($products->enabled()) {
            [$data, $productError] = ProductSalesRepository::attempt(fn () => [
                'orders' => $products->orderCount($from, $to),
                'top'    => $products->productSales($from, $to)->sortByDesc('qty')->take(5)->values(),
            ]);
            $orderCount  = $data['orders'] ?? null;
            $topProducts = $data['top'] ?? null;
        }

        return view('components.bi.beranda-analytics', [
            'from'         => $from,
            'to'           => $to,
            'group'        => $group,
            'periodError'  => $periodError,
            'presets'      => $this->presets(),
            'kpi'          => $analytics->kpi($from, $to),
            'trend'        => $analytics->trend($from, $to, $group),
            'channel'      => $analytics->byChannel($from, $to),
            'events'       => $analytics->bazaarPerformance($from, $to),
            'untagged'     => $analytics->untaggedBazaarSales($from, $to),
            'orderCount'   => $orderCount,
            'topProducts'  => $topProducts,
            'productError' => $productError,
        ]);
    }

    /** @return array{0:string,1:string,2:?string} [dari, sampai, pesan error] */
    private function period(): array
    {
        $defaultFrom = now()->subDays(89)->toDateString();   // 90 hari terakhir (sekitar 3 bulan)
        $defaultTo   = now()->toDateString();

        $validator = Validator::make(request()->only(['from', 'to', 'group']), [
            'from'  => 'nullable|date',
            'to'    => 'nullable|date|after_or_equal:from',
            'group' => 'nullable|in:harian,mingguan,bulanan',
        ], [
            'date'           => 'Tanggal tidak valid.',
            'after_or_equal' => 'Tanggal "sampai" tidak boleh sebelum tanggal "dari".',
        ]);

        if ($validator->fails()) {
            return [$defaultFrom, $defaultTo, $validator->errors()->first()];
        }

        $from = request('from') ?: $defaultFrom;
        $to   = request('to') ?: $defaultTo;

        if ((int) abs(Carbon::parse($from)->diffInDays(Carbon::parse($to))) > 366) {
            return [$defaultFrom, $defaultTo, 'Rentang tanggal maksimal 366 hari.'];
        }

        return [$from, $to, null];
    }

    private function presets(): array
    {
        $lastMonth = now()->subMonthNoOverflow();

        return collect([
            'Bulan ini'        => [now()->startOfMonth(), now()],
            '30 hari terakhir' => [now()->subDays(29), now()],
            '3 bulan terakhir' => [now()->subDays(89), now()],
            'Bulan lalu'       => [$lastMonth->copy()->startOfMonth(), $lastMonth->copy()->endOfMonth()],
            'Tahun ini'        => [now()->startOfYear(), now()],
        ])->map(fn ($p) => ['from' => $p[0]->toDateString(), 'to' => $p[1]->toDateString()])->all();
    }
}