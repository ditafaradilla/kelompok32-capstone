<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BazaarStockEstimator;
use App\Services\SalesForecast;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ForecastController extends Controller
{
    public function index(Request $request, SalesForecast $forecast, BazaarStockEstimator $bazaar)
    {
        $request->validate([
            'bazar_ikut' => 'nullable|in:0,1',
            'lokasi'     => 'nullable|string|max:100',
            'hari'       => 'nullable|integer|min:1|max:14',
        ]);

        // ---------- Prediksi total penjualan ----------
        $includeBazaar = $request->input('bazar_ikut', '1') === '1';

        // Data latihan: sampai 12 minggu penuh terakhir (sekitar 3 bulan), menyesuaikan data yang ada
        $history = $forecast->weeklyHistory(SalesForecast::WINDOW_WEEKS, $includeBazaar);
        $enough  = $history['count'] >= SalesForecast::MIN_WEEKS;

        $result = $chart = $budget = null;
        $periods = [];

        if ($enough) {
            $result = $forecast->build($history);

            $lastStart = Carbon::parse($history['keys'][$history['count'] - 1]);
            $maxH      = $result['max_horizon'];

            // Tanggal setiap kartu perkiraan (2 dan 4 minggu)
            foreach ([2, 4] as $h) {
                $start = $lastStart->copy()->addWeek();
                $end   = $start->copy()->addWeeks($h)->subDay();
                $periods[$h] = $start->format('d/m/Y') . ' - ' . $end->format('d/m/Y');
            }

            $futureLabels = [];
            for ($i = 1; $i <= $maxH; $i++) {
                $futureLabels[] = $lastStart->copy()->addWeeks($i)->locale('id')->translatedFormat('d M');
            }

            $lastActual = $history['values'][$history['count'] - 1];
            $padding    = array_fill(0, $history['count'] - 1, null);

            $chart = [
                'labels'   => array_merge($history['labels'], $futureLabels),
                'history'  => array_merge($history['values'], array_fill(0, $maxH, null)),
                'forecast' => array_merge($padding, [$lastActual], array_fill(0, $maxH, $result['per_week'])),
            ];

            $budget = $forecast->stockBudget($history, $result['horizons'][$maxH]['total']);
        }

        // ---------- Perkiraan stok bazar berikutnya ----------
        $locations = $bazaar->locations();
        $selected  = $request->input('lokasi') ?: ($bazaar->latestLocation() ?? 'semua');
        if ($selected !== 'semua' && ! in_array($selected, $locations, true)) {
            $selected = 'semua';
        }

        $events      = $bazaar->pastEvents($selected === 'semua' ? null : $selected);
        $allCount    = $selected === 'semua' ? $events->count() : $bazaar->pastEvents(null)->count();
        $defaultDays = max(1, (int) round($events->avg('days') ?? 1));
        $days        = (int) ($request->input('hari') ?: $defaultDays);
        $estimate    = $bazaar->estimate($events, $days);

        return view('Admin.bi.forecast', [
            'includeBazaar' => $includeBazaar,
            'history'       => $history,
            'enough'        => $enough,
            'minWeeks'      => SalesForecast::MIN_WEEKS,
            'result'        => $result,
            'periods'       => $periods,
            'chart'         => $chart,
            'budget'        => $budget,
            'locations'     => $locations,
            'selected'      => $selected,
            'events'        => $events,
            'allCount'      => $allCount,
            'days'          => $days,
            'estimate'      => $estimate,
        ]);
    }
}