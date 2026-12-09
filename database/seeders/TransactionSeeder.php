<?php

namespace Database\Seeders;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * DATA CONTOH (DUMMY) pembukuan Baby Corner - hanya untuk uji coba dan demo.
 *
 * Jalankan : php artisan db:seed --class=TransactionSeeder
 * TIDAK menghapus atau mengubah data apa pun yang sudah ada di database.
 * Aman dijalankan berulang: baris yang no. referensinya (awalan "DMY-")
 * sudah ada akan dilewati, jadi tidak dobel.
 *
 * Tanggal dibuat relatif terhadap hari ini (hari_lalu), jadi laporan
 * "Bulan ini", "Bulan lalu", dan "Tahun ini" selalu terisi.
 * Jangan memakai awalan "DMY-" untuk no. referensi transaksi asli.
 */
class TransactionSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = User::where('role', 'admin')->value('id');

        // [hari_lalu, jenis, kategori, nominal, status, metode, nama_bazar, keterangan, lokasi_bazar, jumlah_barang]
        $rows = [
            [1, 'income', 'Penjualan Online', 1250000, 'lunas', 'Transfer Bank', null, 'Pesanan online: 5 set jumper bayi katun newborn', null, null],
            [2, 'income', 'Penjualan Online', 865000, 'lunas', 'QRIS', null, 'Pesanan online: 10 setelan piyama bayi motif', null, null],
            [2, 'expense', 'Pembelian Stok / Barang', 6500000, 'lunas', 'Transfer Bank', null, 'Restok 100 setelan bayi dari supplier konveksi', null, null],
            [3, 'income', 'Penjualan Online', 2340000, 'lunas', 'Transfer Bank', null, 'Pesanan online: 2 lusin romper bayi 0-6 bulan', null, null],
            [4, 'income', 'Penjualan Offline / Langsung', 4800000, 'lunas', 'Transfer Bank', null, 'Pesanan grosir reseller: 8 lusin setelan bayi campur', null, null],
            [5, 'expense', 'Ongkos Kirim', 485000, 'lunas', 'Tunai', null, 'Ongkir paket pesanan online pekan ini', null, null],
            [6, 'income', 'Penjualan Online', 675000, 'lunas', 'E-Wallet', null, 'Pesanan online: 3 set baju bayi + topi', null, null],
            [7, 'income', 'Penjualan Offline / Langsung', 3600000, 'belum_lunas', 'Transfer Bank', null, 'Grosir reseller, pembayaran tempo 14 hari', null, null],
            [8, 'expense', 'Pembelian Stok / Barang', 4200000, 'belum_lunas', 'Transfer Bank', null, 'Restok romper dan jumper dari supplier, tempo 30 hari', null, null],
            [9, 'income', 'Penjualan Online', 1580000, 'lunas', 'QRIS', null, 'Pesanan online: 7 setelan bayi lengan panjang', null, null],
            [10, 'expense', 'Gaji & Upah', 1800000, 'lunas', 'Transfer Bank', null, 'Upah bulanan admin packing', null, null],
            [11, 'income', 'Penjualan Online', 990000, 'lunas', 'Transfer Bank', null, 'Pesanan online: 4 set baju bayi perempuan', null, null],
            [12, 'expense', 'Pemasaran & Iklan', 750000, 'lunas', 'E-Wallet', null, 'Iklan Instagram dan marketplace', null, null],
            [14, 'income', 'Penjualan Online', 1760000, 'lunas', 'QRIS', null, 'Pesanan online: 8 setelan bayi katun', null, null],
            [15, 'expense', 'Operasional Toko', 420000, 'lunas', 'Tunai', null, 'Plastik packing, lakban, dan label', null, null],
            [17, 'income', 'Penjualan Online', 2125000, 'lunas', 'Transfer Bank', null, 'Pesanan online: 1 lusin jumper + 6 setelan', null, null],
            [19, 'expense', 'Operasional Toko', 350000, 'lunas', 'Transfer Bank', null, 'Listrik dan internet toko', null, null],
            [20, 'income', 'Penjualan Offline / Langsung', 2900000, 'lunas', 'Tunai', null, 'Pembelian langsung di gudang: 5 lusin setelan bayi', null, null],
            [21, 'expense', 'Ongkos Kirim', 390000, 'lunas', 'Tunai', null, 'Ongkir paket pesanan online', null, null],
            [22, 'income', 'Pemasukan Lainnya', 150000, 'lunas', 'Tunai', null, 'Penjualan kardus bekas', null, null],
            [26, 'expense', 'Pembelian Stok / Barang', 7800000, 'lunas', 'Transfer Bank', null, 'Restok setelan bayi dan sarung tangan kaki dari supplier', null, null],
            [27, 'income', 'Penjualan Online', 1430000, 'lunas', 'QRIS', null, 'Pesanan online: 6 setelan bayi motif', null, null],
            [28, 'income', 'Penjualan Offline / Langsung', 5400000, 'lunas', 'Transfer Bank', null, 'Pesanan grosir reseller: 9 lusin setelan bayi', null, null],
            [29, 'expense', 'Ongkos Kirim', 520000, 'lunas', 'Tunai', null, 'Ongkir paket pesanan online', null, null],
            [30, 'income', 'Penjualan Online', 2210000, 'lunas', 'Transfer Bank', null, 'Pesanan online: 2 lusin romper bayi', null, null],
            [33, 'income', 'Penjualan Online', 980000, 'lunas', 'E-Wallet', null, 'Pesanan online: 4 jumper bayi katun', null, null],
            [35, 'expense', 'Gaji & Upah', 1800000, 'lunas', 'Transfer Bank', null, 'Upah bulanan admin packing', null, null],
            [36, 'income', 'Penjualan Online', 1875000, 'lunas', 'QRIS', null, 'Pesanan online: 8 setelan bayi lengan pendek', null, null],
            [37, 'expense', 'Pemasaran & Iklan', 900000, 'lunas', 'E-Wallet', null, 'Iklan Instagram dan marketplace', null, null],
            [38, 'income', 'Penjualan Online', 2640000, 'lunas', 'Transfer Bank', null, 'Pesanan online: 3 lusin piyama bayi', null, null],
            [40, 'income', 'Penjualan Bazar', 5200000, 'lunas', 'Tunai', 'Bazar Bunda & Baby Fair', 'Penjualan hari pertama bazar', 'Bandung', 80],
            [41, 'income', 'Penjualan Bazar', 3850000, 'lunas', 'QRIS', 'Bazar Bunda & Baby Fair', 'Penjualan hari kedua bazar', 'Bandung', 59],
            [41, 'expense', 'Biaya Bazar (Sewa & Operasional)', 350000, 'lunas', 'Tunai', 'Bazar Bunda & Baby Fair', 'Transport dan konsumsi tim bazar', 'Bandung', null],
            [44, 'expense', 'Biaya Bazar (Sewa & Operasional)', 1500000, 'lunas', 'Transfer Bank', 'Bazar Bunda & Baby Fair', 'Sewa booth bazar 2 hari', 'Bandung', null],
            [45, 'expense', 'Operasional Toko', 410000, 'lunas', 'Transfer Bank', null, 'Listrik dan internet toko', null, null],
            [47, 'income', 'Penjualan Online', 1120000, 'lunas', 'Transfer Bank', null, 'Pesanan online: 5 setelan bayi', null, null],
            [49, 'expense', 'Ongkos Kirim', 460000, 'lunas', 'Tunai', null, 'Ongkir paket pesanan online', null, null],
            [50, 'income', 'Penjualan Online', 1690000, 'lunas', 'QRIS', null, 'Pesanan online: 7 romper bayi', null, null],
            [52, 'income', 'Penjualan Offline / Langsung', 3100000, 'lunas', 'Transfer Bank', null, 'Pesanan grosir reseller: 5 lusin setelan bayi', null, null],
            [53, 'expense', 'Pembelian Stok / Barang', 3600000, 'lunas', 'Transfer Bank', null, 'Restok baju bayi newborn dari supplier', null, null],
            [57, 'expense', 'Pembelian Stok / Barang', 6200000, 'lunas', 'Transfer Bank', null, 'Restok setelan bayi dari supplier konveksi', null, null],
            [58, 'income', 'Penjualan Online', 1320000, 'lunas', 'QRIS', null, 'Pesanan online: 6 setelan bayi', null, null],
            [60, 'income', 'Penjualan Offline / Langsung', 4500000, 'lunas', 'Transfer Bank', null, 'Pesanan grosir reseller: 8 lusin setelan bayi', null, null],
            [62, 'income', 'Penjualan Online', 1980000, 'lunas', 'Transfer Bank', null, 'Pesanan online: 9 jumper bayi', null, null],
            [64, 'expense', 'Gaji & Upah', 1800000, 'lunas', 'Transfer Bank', null, 'Upah bulanan admin packing', null, null],
            [66, 'income', 'Penjualan Online', 2450000, 'lunas', 'E-Wallet', null, 'Pesanan online: 2 lusin setelan bayi', null, null],
            [67, 'expense', 'Pemasaran & Iklan', 650000, 'lunas', 'E-Wallet', null, 'Iklan Instagram', null, null],
            [68, 'income', 'Penjualan Bazar', 3200000, 'lunas', 'Tunai', 'Bazar Akhir Pekan Sekolah Bunda', 'Penjualan bazar sekolah', 'Bandung', 50],
            [69, 'expense', 'Biaya Bazar (Sewa & Operasional)', 1000000, 'lunas', 'Transfer Bank', 'Bazar Akhir Pekan Sekolah Bunda', 'Sewa booth bazar sekolah', 'Bandung', null],
            [70, 'expense', 'Ongkos Kirim', 430000, 'lunas', 'Tunai', null, 'Ongkir paket pesanan online', null, null],
            [71, 'income', 'Penjualan Online', 1100000, 'lunas', 'QRIS', null, 'Pesanan online: 5 romper bayi', null, null],
            [73, 'income', 'Penjualan Offline / Langsung', 2800000, 'lunas', 'Transfer Bank', null, 'Pesanan grosir reseller: 5 lusin setelan bayi', null, null],
            [75, 'expense', 'Operasional Toko', 380000, 'lunas', 'Tunai', null, 'Plastik packing dan listrik', null, null],
            [76, 'income', 'Penjualan Online', 1560000, 'lunas', 'Transfer Bank', null, 'Pesanan online: 7 setelan bayi', null, null],
            [79, 'expense', 'Pembelian Stok / Barang', 5100000, 'lunas', 'Transfer Bank', null, 'Restok jumper dan romper dari supplier', null, null],
        ];

        foreach ($rows as $i => [$daysAgo, $type, $category, $amount, $status, $method, $event, $description, $location, $qty]) {
            $reference = 'DMY-' . str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT);

            // Lewati jika data contoh ini sudah pernah dibuat (termasuk yang sudah dihapus lewat aplikasi)
            if (Transaction::withTrashed()->where('reference', $reference)->exists()) {
                continue;
            }

            Transaction::create([
                'transaction_date' => now()->subDays($daysAgo)->toDateString(),
                'type'             => $type,
                'category'         => $category,
                'amount'           => $amount,
                'payment_status'   => $status,
                'payment_method'   => $method,
                'reference'        => $reference,
                'event_name'       => $event,
                'event_location'   => $location,
                'quantity'         => $qty,
                'description'      => $description,
                'created_by'       => $adminId,
            ]);
        }
    }
}