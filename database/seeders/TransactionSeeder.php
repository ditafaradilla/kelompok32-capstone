<?php

namespace Database\Seeders;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class TransactionSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = User::where('role', 'admin')->value('id');

        if (!$adminId) {
            $this->command?->error(
                'User admin belum ada. Jalankan AdminSeeder terlebih dahulu.'
            );

            return;
        }

        /*
         * DATA DUMMY BABY CORNER
         *
         * Periode:
         * 1 Oktober 2025 sampai tanggal hari ini.
         *
         * Hari penjualan:
         * Senin, Jumat, Sabtu, dan Minggu.
         *
         * Pembelian stok:
         * Sekali setiap minggu, pada hari Rabu.
         *
         * Tidak ada transaksi gaji karyawan.
         */

        $today = Carbon::today();
        $startDate = Carbon::create(2025, 10, 1)->startOfDay();

        $transactions = [];

        $paymentMethods = [
            'Tunai',
            'Transfer Bank',
            'QRIS',
            'E-Wallet',
        ];

        $onlineSalesAmounts = [
            125000, 175000, 225000, 275000,
            325000, 375000, 425000, 475000,
        ];

        $offlineSalesAmounts = [
            150000, 200000, 250000, 300000,
            350000, 400000, 450000, 500000,
        ];

        $bazarSalesAmounts = [
            450000, 550000, 650000, 750000,
            850000, 950000, 1100000, 1250000,
        ];

        $stockAmounts = [
            850000, 950000, 1100000, 1250000,
            1400000, 1550000, 1700000, 1300000,
        ];

        $shippingAmounts = [
            15000, 20000, 25000, 30000,
            35000, 40000, 45000,
        ];

        $bazarCosts = [
            50000, 65000, 75000, 85000,
            100000, 115000, 125000,
        ];

        /*
         * Katalog produk yang dibeli pelanggan.
         * Harga dalam rupiah.
         */
        $products = [
            ['name' => 'Kaos Bayi Katun Combed Lembut', 'price' => 45000],
            ['name' => 'Atasan Bayi Lengan Panjang', 'price' => 55000],
            ['name' => 'Celana Bayi Katun', 'price' => 40000],
            ['name' => 'Jumpsuit Bayi Katun', 'price' => 75000],
            ['name' => 'Jumper Bayi Pendek', 'price' => 60000],
            ['name' => 'Setelan Tidur Bayi', 'price' => 85000],
            ['name' => 'Dress Bayi Katun', 'price' => 70000],
            ['name' => 'Cardigan Bayi', 'price' => 65000],
            ['name' => 'Topi Bayi Katun', 'price' => 25000],
            ['name' => 'Set Sarung Tangan dan Kaki Bayi', 'price' => 30000],
            ['name' => 'Rompi Bayi Katun', 'price' => 35000],
            ['name' => 'Setelan Baju Bayi Newborn', 'price' => 95000],
        ];

        /*
         * Lokasi bazar dummy.
         * Lokasi bergantian berdasarkan minggu penyelenggaraan.
         */
        $bazarLocations = [
            'Lapangan Pantai Seruni, Bantaeng',
            'Pasar Sentral Bantaeng',
            'Lapangan Pantai Marina, Bantaeng',
        ];

        $weekNumber = 0;
        $previousWeek = null;

        for (
            $date = $startDate->copy();
            $date->lte($today);
            $date->addDay()
        ) {
            $dayOfWeek = (int) $date->dayOfWeek;

            $currentWeek = $date->copy()
                ->startOfWeek(Carbon::MONDAY)
                ->toDateString();

            if ($currentWeek !== $previousWeek) {
                $weekNumber++;
                $previousWeek = $currentWeek;
            }

            /*
             * 1. PEMBELIAN STOK
             * Satu kali setiap minggu pada hari Rabu.
             */
            if ($dayOfWeek === Carbon::WEDNESDAY) {
                $stockAmount = $stockAmounts[
                    ($weekNumber - 1) % count($stockAmounts)
                ];

                $transactions[] = [
                    $date->toDateString(),
                    'expense',
                    'Pembelian Stok / Barang',
                    $stockAmount,
                    'lunas',
                    'Transfer Bank',
                    null,
                    'Pembelian stok mingguan pakaian bayi dan perlengkapan bayi dari supplier',
                ];

                /*
                 * Operasional toko pada minggu tertentu.
                 */
                if ($weekNumber % 4 === 1) {
                    $transactions[] = [
                        $date->toDateString(),
                        'expense',
                        'Operasional Toko',
                        50000 + (($weekNumber % 4) * 15000),
                        'lunas',
                        'Tunai',
                        null,
                        'Pembelian perlengkapan packing, plastik, label, dan kebutuhan toko',
                    ];
                }
            }

            /*
             * 2. PENJUALAN
             * Hanya Senin, Jumat, Sabtu, dan Minggu.
             */
            $isSalesDay = in_array(
                $dayOfWeek,
                [
                    Carbon::MONDAY,
                    Carbon::FRIDAY,
                    Carbon::SATURDAY,
                    Carbon::SUNDAY,
                ],
                true
            );

            if (!$isSalesDay) {
                continue;
            }

            /*
             * Bazar diadakan sesekali.
             */
            $isBazar = (
                in_array(
                    $dayOfWeek,
                    [Carbon::SATURDAY, Carbon::SUNDAY],
                    true
                )
                && (
                    $weekNumber % 3 === 0
                    || (
                        $weekNumber % 5 === 0
                        && $dayOfWeek === Carbon::SUNDAY
                    )
                )
            );

            $event = null;

            /*
             * Penentuan kategori dan nominal penjualan.
             */
            if ($isBazar) {
                $amount = $bazarSalesAmounts[
                    ($weekNumber + $dayOfWeek)
                    % count($bazarSalesAmounts)
                ];

                $category = 'Penjualan Bazar';

                $description =
                    'Penjualan pakaian bayi dan perlengkapan bayi di bazar atau pasar malam lingkungan';

                $method = ($weekNumber % 2 === 0)
                    ? 'Tunai'
                    : 'QRIS';

                $event = 'Pasar Malam Warga - Minggu ' . $weekNumber;
            } elseif ($dayOfWeek === Carbon::MONDAY) {
                $amount = $onlineSalesAmounts[
                    $weekNumber % count($onlineSalesAmounts)
                ];

                $category = 'Penjualan Online';

                $description =
                    'Pesanan pakaian bayi melalui marketplace atau media sosial';

                $method = $paymentMethods[
                    $weekNumber % count($paymentMethods)
                ];
            } elseif ($dayOfWeek === Carbon::FRIDAY) {
                if ($weekNumber % 3 === 0) {
                    $amount = $offlineSalesAmounts[
                        ($weekNumber + 2)
                        % count($offlineSalesAmounts)
                    ];

                    $category = 'Penjualan Offline / Langsung';

                    $description =
                        'Penjualan langsung pakaian bayi kepada pelanggan';

                    $method = ($weekNumber % 2 === 0)
                        ? 'Tunai'
                        : 'QRIS';
                } else {
                    $amount = $onlineSalesAmounts[
                        ($weekNumber + 3)
                        % count($onlineSalesAmounts)
                    ];

                    $category = 'Penjualan Online';

                    $description =
                        'Pesanan online pakaian bayi dari pelanggan';

                    $method = $paymentMethods[
                        ($weekNumber + 1)
                        % count($paymentMethods)
                    ];
                }
            } elseif ($dayOfWeek === Carbon::SATURDAY) {
                $amount = $offlineSalesAmounts[
                    ($weekNumber + 3)
                    % count($offlineSalesAmounts)
                ];

                $category = 'Penjualan Offline / Langsung';

                $description =
                    'Penjualan langsung pakaian bayi pada akhir pekan';

                $method = ($weekNumber % 2 === 0)
                    ? 'Tunai'
                    : 'QRIS';
            } else {
                if ($weekNumber % 2 === 0) {
                    $amount = $offlineSalesAmounts[
                        ($weekNumber + 4)
                        % count($offlineSalesAmounts)
                    ];

                    $category = 'Penjualan Offline / Langsung';

                    $description =
                        'Penjualan langsung pakaian bayi kepada pelanggan pada hari Minggu';

                    $method = 'Tunai';
                } else {
                    $amount = $onlineSalesAmounts[
                        ($weekNumber + 5)
                        % count($onlineSalesAmounts)
                    ];

                    $category = 'Penjualan Online';

                    $description =
                        'Pesanan online pakaian bayi pada hari Minggu';

                    $method = 'Transfer Bank';
                }
            }

            /*
             * Status pembayaran.
             */
            $status = (
                $category === 'Penjualan Online'
                && $weekNumber % 13 === 0
            ) ? 'belum_lunas' : 'lunas';

            /*
             * SIMPAN TRANSAKSI PEMASUKAN.
             */
            $transactions[] = [
                $date->toDateString(),
                'income',
                $category,
                $amount,
                $status,
                $method,
                $event,
                $description,
            ];

            /*
             * 3. BIAYA BAZAR
             */
            if ($isBazar) {
                $transactions[] = [
                    $date->toDateString(),
                    'expense',
                    'Biaya Bazar (Sewa dan Operasional)',
                    $bazarCosts[
                        ($weekNumber + $dayOfWeek)
                        % count($bazarCosts)
                    ],
                    'lunas',
                    'Tunai',
                    $event,
                    'Biaya sewa tempat dan operasional mengikuti bazar atau pasar malam',
                ];
            }

            /*
             * 4. ONGKOS KIRIM
             */
            if ($category === 'Penjualan Online') {
                $transactions[] = [
                    $date->toDateString(),
                    'expense',
                    'Ongkos Kirim',
                    $shippingAmounts[
                        ($weekNumber + $dayOfWeek)
                        % count($shippingAmounts)
                    ],
                    'lunas',
                    'Tunai',
                    null,
                    'Biaya pengiriman pesanan online kepada pelanggan',
                ];
            }

            /*
             * 5. PEMASARAN DAN IKLAN
             */
            if (
                $dayOfWeek === Carbon::MONDAY
                && $weekNumber % 2 === 0
            ) {
                $transactions[] = [
                    $date->toDateString(),
                    'expense',
                    'Pemasaran dan Iklan',
                    50000 + (($weekNumber % 4) * 25000),
                    'lunas',
                    'E-Wallet',
                    null,
                    'Promosi produk melalui media sosial atau marketplace',
                ];
            }
        }

        /*
         * 6. URUTKAN BERDASARKAN TANGGAL.
         */
        usort(
            $transactions,
            static fn (array $a, array $b): int =>
                strcmp($a[0], $b[0])
        );

        /*
         * 7. SIMPAN ATAU PERBARUI DATA DUMMY.
         */
        foreach (
            $transactions as $index => [
                $transactionDate,
                $type,
                $category,
                $amount,
                $status,
                $method,
                $event,
                $description,
            ]
        ) {
            $reference = 'DMY-' . str_pad(
                (string) ($index + 1),
                3,
                '0',
                STR_PAD_LEFT
            );

            $transaction = Transaction::withTrashed()
                ->firstOrNew([
                    'reference' => $reference,
                ]);

            if (
                $transaction->exists
                && method_exists($transaction, 'trashed')
                && $transaction->trashed()
            ) {
                $transaction->restore();
            }

            /*
             * Lokasi bazar berdasarkan minggu penyelenggaraan.
             * Transaksi pemasukan dan biaya bazar menggunakan
             * lokasi yang sama untuk acara yang sama.
             */
            $isBazarTransaction = !empty($event);

            $eventWeek = Carbon::parse($transactionDate)
                ->startOfWeek(Carbon::MONDAY);

            $firstWeek = $startDate->copy()
                ->startOfWeek(Carbon::MONDAY);

            $eventWeekIndex = (int) (
                $firstWeek->diffInDays($eventWeek) / 7
            );

            $eventLocation = $isBazarTransaction
                ? $bazarLocations[
                    $eventWeekIndex % count($bazarLocations)
                ]
                : null;

            /*
             * Tambahkan rincian produk pada pembelian pelanggan.
             * Hanya transaksi pemasukan yang mendapatkan rincian.
             * Nominal rincian selalu sama dengan amount transaksi.
             */
            if ($type === 'income') {
                $description .= "\n\nRincian pembelian pelanggan:\n"
                    . $this->buildProductDetails(
                        (int) $amount,
                        (int) $index,
                        $products
                    );
            }

            /*
             * Jumlah barang hanya dicatat untuk penjualan bazar.
             * Asumsi simulasi: rata-rata Rp75.000 per barang.
             */
            $quantity = (
                $type === 'income'
                && $category === 'Penjualan Bazar'
            )
                ? max(1, (int) round($amount / 75000))
                : null;

            $transaction->fill([
                'transaction_date' => $transactionDate,
                'type'             => $type,
                'category'         => $category,
                'amount'           => $amount,
                'payment_status'   => $status,
                'payment_method'   => $method,
                'event_name'       => $event,
                'event_location'   => $eventLocation,
                'quantity'         => $quantity,
                'description'      => $description,
                'created_by'       => $adminId,
            ]);

            $transaction->save();
        }

        $this->command?->info(
            'Seeder selesai. Data dummy Baby Corner dari '
            . $startDate->toDateString()
            . ' sampai '
            . $today->toDateString()
            . ' telah diperbarui.'
        );
    }

    /**
     * Membuat rincian pembelian produk dengan total
     * yang sama persis dengan nominal transaksi.
     */
    private function buildProductDetails(
        int $amount,
        int $seed,
        array $products
    ): string {
        $unit = 5000;

        if ($amount <= 0 || $amount % $unit !== 0) {
            return 'Rincian produk tidak dapat dibuat karena nominal '
                . 'transaksi bukan kelipatan Rp5.000.';
        }

        $target = intdiv($amount, $unit);
        $productCount = count($products);

        /*
         * Variasikan urutan produk agar kombinasi pembelian
         * tidak selalu sama untuk setiap transaksi.
         */
        $offset = $seed % $productCount;

        $orderedProducts = array_merge(
            array_slice($products, $offset),
            array_slice($products, 0, $offset)
        );

        /*
         * Dynamic programming untuk mencari kombinasi produk
         * dengan total harga yang tepat sama dengan transaksi.
         */
        $dp = array_fill(0, $target + 1, PHP_INT_MAX);
        $previous = array_fill(0, $target + 1, null);

        $dp[0] = 0;

        for ($value = 1; $value <= $target; $value++) {
            foreach ($orderedProducts as $product) {
                $productUnits = intdiv($product['price'], $unit);

                if (
                    $value < $productUnits
                    || $dp[$value - $productUnits] === PHP_INT_MAX
                ) {
                    continue;
                }

                $candidate = $dp[$value - $productUnits] + 1;

                if ($candidate < $dp[$value]) {
                    $dp[$value] = $candidate;

                    $previous[$value] = $product;
                }
            }
        }

        /*
         * Susun kembali kombinasi produk yang ditemukan.
         */
        $quantities = [];
        $remaining = $target;

        while ($remaining > 0 && $previous[$remaining] !== null) {
            $product = $previous[$remaining];

            $name = $product['name'];
            $price = $product['price'];
            $productUnits = intdiv($price, $unit);

            if (!isset($quantities[$name])) {
                $quantities[$name] = [
                    'price' => $price,
                    'quantity' => 0,
                ];
            }

            $quantities[$name]['quantity']++;

            $remaining -= $productUnits;
        }

        if ($remaining !== 0) {
            return 'Rincian produk belum dapat disusun.';
        }

        /*
         * Format rincian pembelian.
         */
        $details = [];
        $total = 0;

        foreach ($quantities as $name => $item) {
            $subtotal = $item['price'] * $item['quantity'];
            $total += $subtotal;

            $details[] = '- ' . $item['quantity']
                . 'x ' . $name
                . ' @Rp' . number_format($item['price'], 0, ',', '.')
                . ' = Rp' . number_format($subtotal, 0, ',', '.');
        }

        $details[] = 'Total pembelian: Rp'
            . number_format($total, 0, ',', '.');

        return implode("\n", $details);
    }
}
