<?php

namespace App\Services;

use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class BazaarStockEstimator
{
    public const MIN_EVENTS = 2;
    public const SAFETY = 0.2;

    /**
     * Sumber transaksi penjualan bazar yang sudah lunas.
     */
    private function salesBase(): Builder
    {
        return Transaction::query()
            ->where('type', Transaction::TYPE_INCOME)
            ->where('payment_status', Transaction::STATUS_PAID)
            ->where('category', Transaction::BAZAAR_SALES_CATEGORY)
            ->whereNotNull('event_name')
            ->where('event_name', '!=', '');
    }

    /**
     * Daftar lokasi bazar yang pernah dicatat.
     */
    public function locations(): array
    {
        return $this->salesBase()
            ->whereNotNull('event_location')
            ->where('event_location', '!=', '')
            ->distinct()
            ->orderBy('event_location')
            ->pluck('event_location')
            ->all();
    }

    /**
     * Lokasi dari bazar dengan transaksi terbaru.
     */
    public function latestLocation(): ?string
    {
        return $this->pastEvents(null)
            ->first(fn ($event) => !empty($event->location))
            ?->location;
    }

    /**
     * Riwayat bazar berdasarkan nama, lokasi,
     * dan rentang tanggal penyelenggaraan.
     *
     * Catatan:
     * Rentang tanggal masih berdasarkan transaksi,
     * bukan tanggal resmi acara.
     */
    public function pastEvents(?string $location): Collection
    {
        return $this->salesBase()
            ->when(
                $location !== null && $location !== '' && $location !== 'semua',
                fn ($query) => $query->where('event_location', $location)
            )
            ->toBase()
            ->selectRaw('
                event_name,
                event_location,
                MIN(transaction_date) AS start_date,
                MAX(transaction_date) AS end_date,
                COUNT(*) AS sales_count,
                COUNT(quantity) AS qty_count,
                SUM(quantity) AS total_pcs,
                SUM(amount) AS total_sales
            ')
            ->groupBy(
                'event_name',
                'event_location',
                \Illuminate\Support\Facades\DB::raw('DATE(transaction_date)')
            )
            ->orderBy('start_date')
            ->get()
            ->groupBy(fn ($row) => $row->event_name . '|' . $row->event_location)
            // Hari yang berurutan adalah satu penyelenggaraan; ada jeda berarti bazar yang lain.
            ->flatMap(fn ($rows) => $rows->chunkWhile(
                fn ($row, $key, $chunk) => Carbon::parse($chunk->last()->start_date)
                    ->startOfDay()
                    ->addDay()
                    ->isSameDay(Carbon::parse($row->start_date))
            ))
            ->map(function ($rows) {
                $start = Carbon::parse($rows->first()->start_date)->startOfDay();
                $end = Carbon::parse($rows->last()->end_date)->startOfDay();

                return (object) [
                    'name' => $rows->first()->event_name,
                    'location' => $rows->first()->event_location,
                    'start' => $start->toDateString(),
                    'end' => $end->toDateString(),
                    'days' => $rows->count(),
                    'sales' => (float) $rows->sum('total_sales'),

                    'pcs' => (int) $rows->sum('qty_count') === (int) $rows->sum('sales_count')
                        ? (int) $rows->sum('total_pcs')
                        : null,
                ];
            })
            ->filter(fn ($event) => $event->sales > 0)
            ->sortByDesc('end')
            ->values();
    }

    /**
     * Estimasi penjualan dan kebutuhan jumlah barang.
     */
    public function estimate(Collection $events, int $days): array
    {
        $events = $events->values();
        $count = $events->count();

        if ($days < 1) {
            return [
                'ok' => false,
                'reason' => 'Durasi bazar harus minimal 1 hari.',
                'count' => $count,
                'min' => self::MIN_EVENTS,
            ];
        }

        if ($count < self::MIN_EVENTS) {
            return [
                'ok' => false,
                'reason' => 'Data belum mencukupi untuk membuat estimasi.',
                'count' => $count,
                'min' => self::MIN_EVENTS,
            ];
        }

        $totalDays = (int) $events->sum('days');

        if ($totalDays <= 0) {
            return [
                'ok' => false,
                'reason' => 'Durasi riwayat bazar tidak valid.',
                'count' => $count,
                'min' => self::MIN_EVENTS,
            ];
        }

        $totalSales = (float) $events->sum('sales');
        $salesPerDay = $totalSales / $totalDays;

        $expectedSales = $salesPerDay * $days;
        $targetSales = $expectedSales * (1 + self::SAFETY);

        $eventsWithQuantity = $events->filter(
            fn ($event) => $event->pcs !== null
        );

        $quantityEvents = $eventsWithQuantity->count();
        $quantityDays = (int) $eventsWithQuantity->sum('days');

        $pcsPerDay = (
            $quantityEvents >= self::MIN_EVENTS && $quantityDays > 0
        )
            ? $eventsWithQuantity->sum('pcs') / $quantityDays
            : null;

        $expectedPcs = $pcsPerDay !== null
            ? (int) ceil($pcsPerDay * $days)
            : null;

        $targetPcs = $pcsPerDay !== null
            ? (int) ceil($pcsPerDay * $days * (1 + self::SAFETY))
            : null;

        return [
            'ok' => true,
            'count' => $count,
            'total_days' => $totalDays,
            'days' => $days,

            'total_sales' => (int) round($totalSales),
            'safety' => (int) (self::SAFETY * 100),

            'sales_per_day' => (int) round($salesPerDay),
            'expected_sales' => (int) round($expectedSales),
            'target_sales' => (int) round($targetSales),

            'pcs_events' => $quantityEvents,
            'pcs_per_day' => $pcsPerDay !== null
                ? round($pcsPerDay, 1)
                : null,

            'expected_pcs' => $expectedPcs,
            'target_pcs' => $targetPcs,
        ];
    }
}
