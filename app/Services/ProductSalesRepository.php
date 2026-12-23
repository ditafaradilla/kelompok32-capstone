<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ProductSalesRepository
{
    public function enabled(): bool
    {
        return (bool) config('bi.product_sales.enabled', true);
    }

    public static function attempt(callable $fn): array
    {
        try {
            return [$fn(), null];
        } catch (\Throwable $e) {
            report($e);

            return [
                null,
                'Gagal membaca detail produk dari Pembukuan: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Menghitung jumlah transaksi penjualan lunas.
     */
    public function orderCount(string $from, string $to): int
    {
        return DB::table('transactions')
            ->where('type', 'income')
            ->where('payment_status', 'lunas')
            ->whereDate('transaction_date', '>=', $from)
            ->whereDate('transaction_date', '<=', $to)
            ->count();
    }

    /**
     * Membaca detail produk dari kolom description transaksi.
     */
    public function productSales(string $from, string $to): Collection
    {
        $transactions = DB::table('transactions')
            ->select('description')
            ->where('type', 'income')
            ->where('payment_status', 'lunas')
            ->whereDate('transaction_date', '>=', $from)
            ->whereDate('transaction_date', '<=', $to)
            ->get();

        $sales = [];

        foreach ($transactions as $transaction) {
            $lines = preg_split('/\r\n|\r|\n/', $transaction->description ?? '');

            foreach ($lines as $line) {
                if (! preg_match(
                    '/^\s*-\s*(\d+)\s*x\s*(.+?)\s*@Rp([\d.]+)\s*=\s*Rp([\d.]+)\s*$/u',
                    $line,
                    $matches
                )) {
                    continue;
                }

                $qty = (int) $matches[1];
                $name = trim($matches[2]);
                $unitPrice = (int) str_replace('.', '', $matches[3]);
                $revenue = (int) str_replace('.', '', $matches[4]);

                if ($qty <= 0 || $name === '') {
                    continue;
                }

                if (! isset($sales[$name])) {
                    $sales[$name] = [
                        'product_id' => null,
                        'name' => $name,
                        'stock' => null,
                        'qty' => 0,
                        'revenue' => 0,
                    ];
                }

                $sales[$name]['qty'] += $qty;
                $sales[$name]['revenue'] += $revenue;
            }
        }

        return collect($sales)
            ->map(fn ($item) => (object) $item)
            ->values();
    }
}
