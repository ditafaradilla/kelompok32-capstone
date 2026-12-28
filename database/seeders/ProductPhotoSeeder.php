<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Menyamakan nama, kategori, warna, dan foto produk contoh (Jumper, Piyama, Romper, Setelan).
 * Harga, stok, dan ukuran tidak disentuh. Katalog dan admin memakai data yang sama.
 * Jalankan: php artisan db:seed --class=ProductPhotoSeeder
 */
class ProductPhotoSeeder extends Seeder
{
    // SKU => [nama, kategori, warna, bahan, deskripsi]. Ditulis mengikuti isi fotonya.
    private const PRODUK = [
        'BC-KOS-100' => ['Romper Rajut Putih Gading', 'Romper', 'Putih Gading', 'Katun Rajut', 'Romper lengan pendek bertekstur rajut yang adem untuk harian.'],
        'BC-RMP-01' => ['Romper Polos Putih', 'Romper', 'Putih', 'Katun Combed 30s', 'Romper dasar lengan pendek dengan kancing snap di bawah.'],
        'BC-RMP-02' => ['Romper Tali Motif Hewan', 'Romper', 'Aneka Warna', 'Katun Terry', 'Romper tali bahu bergambar hewan lucu, nyaman untuk bermain.'],
        'BC-RMP-03' => ['Romper Kemeja Motif Jerapah', 'Romper', 'Coklat', 'Katun Linen', 'Romper berkerah berkancing depan dengan motif jerapah.'],
        'BC-RMP-04' => ['Romper Basic Putih Harian', 'Romper', 'Putih', 'Katun Combed 30s', 'Romper putih lengan pendek untuk dipakai sehari-hari.'],
        'BC-JMP-200' => ['Jumper Rajut Krem', 'Jumper', 'Krem', 'Katun Rajut', 'Jumper rajut lengan panjang berkancing depan, hangat dan lembut.'],
        'BC-JMP-01' => ['Jumper Beruang Jaket Bulu', 'Jumper', 'Krem Salem', 'Katun Fleece', 'Jumper bergambar beruang dipadu jaket bulu yang hangat.'],
        'BC-JMP-02' => ['Jumper Pita Salem', 'Jumper', 'Salem', 'Katun Combed 24s', 'Jumper lengan panjang berenda dengan hiasan pita.'],
        'BC-JMP-03' => ['Jumper Bordir Putih', 'Jumper', 'Putih', 'Katun Interlock', 'Jumper putih lengan panjang dengan bordir tulisan.'],
        'BC-TPI-500' => ['Jumper Motif Hewan', 'Jumper', 'Krem', 'Katun Interlock', 'Jumper tertutup sampai kaki dengan motif hewan kecil.'],
        'BC-PYM-01' => ['Piyama Motif Mungil Krem', 'Piyama', 'Krem', 'Katun Interlock', 'Piyama lengan panjang bermotif kecil untuk tidur nyenyak.'],
        'BC-PYM-02' => ['Piyama Terusan Motif Bunga', 'Piyama', 'Putih Pink', 'Katun Organik', 'Piyama terusan lengan panjang bermotif bunga lembut.'],
        'BC-PYM-03' => ['Piyama Bunga Kecil', 'Piyama', 'Putih', 'Katun Organik', 'Piyama bermotif bunga kecil yang ringan di kulit.'],
        'BC-BDG-400' => ['Piyama Katun Polos', 'Piyama', 'Coklat Biru', 'Katun Bambu', 'Piyama katun polos yang adem dan mudah dipadukan.'],
        'BC-STL-300' => ['Setelan Sweater Macan', 'Setelan', 'Abu Biru', 'Katun Terry', 'Atasan sweater bergambar macan dengan celana panjang senada.'],
        'BC-STL-01' => ['Setelan Rajut Beruang', 'Setelan', 'Krem', 'Katun Rib', 'Setelan rajut hangat dengan gambar beruang.'],
        'BC-STL-02' => ['Setelan Sweater Bintang', 'Setelan', 'Kuning Mustard', 'Katun Terry', 'Sweater motif bintang dipadu celana panjang.'],
        'BC-STL-03' => ['Setelan Garis Hitam Putih', 'Setelan', 'Hitam Putih', 'Katun Combed 30s', 'Kaos dan celana pendek bermotif garis.'],
        'BC-STG-600' => ['Setelan Kaos dan Celana Hijau', 'Setelan', 'Hijau', 'Katun Combed 24s', 'Kaos bermotif dengan celana pendek hijau.'],
    ];

    public function run(): void
    {
        foreach (self::PRODUK as $sku => [$nama, $kategori, $warna, $bahan, $deskripsi]) {
            $product = Product::where('sku', $sku)->first();
            if (! $product) {
                continue;
            }

            $path = 'products/' . strtolower($sku) . '.jpg';
            Storage::disk('public')->put($path, file_get_contents(__DIR__ . '/images/' . strtolower($sku) . '.jpg'));

            $product->update([
                'name'            => $nama,
                'category'        => $kategori,
                'color'           => $warna,
                'bahan'           => $bahan,
                'deskripsi_bahan' => 'Bahan ' . strtolower($bahan) . ' yang nyaman untuk kulit bayi.',
                'description'     => $deskripsi,
                'photo'           => $path,
            ]);

            // Ukuran tiap varian berbeda, jadi warna boleh disamakan
            $product->variants()->update(['warna' => $warna]);
        }
    }
}
