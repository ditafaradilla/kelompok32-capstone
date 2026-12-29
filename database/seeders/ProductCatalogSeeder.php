<?php

namespace Database\Seeders;

use App\Models\Location;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * 13 produk contoh tambahan beserta fotonya.
 * Jalankan: php artisan db:seed --class=ProductCatalogSeeder
 *
 * Foto dari Unsplash (Unsplash License), disimpan di database/seeders/images.
 */
class ProductCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $toko = Location::where('type', 'toko')->first()
            ?? Location::create(['name' => 'Toko Utama', 'code' => 'TKO-01', 'type' => 'toko']);
        $gudang = Location::where('type', 'gudang')->first();

        // [kode, kategori, nama, harga, modal, bahan, deskripsi, [ukuran], warna]
        $products = [
            ['JMP-01', 'Jumper', 'Jumper Hoodie Beruang', 129000, 78000, 'Fleece Lembut', 'Jumper hangat bertudung dengan telinga beruang dan resleting depan.', ['3-6M', '6-9M', '9-12M'], 'Coklat'],
            ['JMP-02', 'Jumper', 'Jumper Rib Navy', 89000, 52000, 'Katun Rib', 'Jumper lengan panjang berbahan rib yang lentur mengikuti gerak bayi.', ['3-6M', '6-9M', '9-12M'], 'Navy'],
            ['JMP-03', 'Jumper', 'Jumper Motif Teal', 85000, 50000, 'Katun Combed 30s', 'Jumper lengan pendek berkancing depan dengan motif hewan.', ['6-9M', '9-12M'], 'Teal'],
            ['PYM-01', 'Piyama', 'Piyama Polos Biru Langit', 79000, 46000, 'Katun Interlock', 'Piyama dua potong yang adem untuk tidur nyenyak.', ['0-3M', '3-6M', '6-9M'], 'Biru Muda'],
            ['PYM-02', 'Piyama', 'Piyama Terusan Motif Salju', 99000, 60000, 'Katun Fleece', 'Piyama terusan tertutup sampai kaki, hangat di malam hari.', ['6-9M', '9-12M'], 'Merah'],
            ['PYM-03', 'Piyama', 'Piyama Putih Kucing Kecil', 82000, 48000, 'Katun Organik', 'Piyama lembut berwarna putih dengan sablon kucing.', ['0-3M', '3-6M'], 'Putih'],
            ['STL-01', 'Setelan', 'Setelan Rib Beruang', 115000, 70000, 'Katun Rib', 'Atasan dan celana rib senada dengan bordir beruang.', ['3-6M', '6-9M', '9-12M'], 'Krem'],
            ['STL-02', 'Setelan', 'Setelan Hoodie Motif Hutan', 135000, 82000, 'Katun Terry', 'Atasan bertudung dipadu celana panjang motif hewan.', ['3-6M', '6-9M'], 'Coklat'],
            ['STL-03', 'Setelan', 'Setelan Overall Kelinci', 119000, 72000, 'Katun Combed 24s', 'Kaos dan overall bergambar kelinci untuk acara santai.', ['3-6M', '6-9M', '9-12M'], 'Biru'],
            ['RMP-01', 'Romper', 'Romper Polos Putih', 55000, 32000, 'Katun Combed 30s', 'Romper dasar lengan pendek dengan kancing snap di bawah.', ['NB', '0-3M', '3-6M'], 'Putih'],
            ['RMP-02', 'Romper', 'Romper Tomat Ceria', 62000, 37000, 'Katun Organik', 'Romper bersablon tomat yang lucu untuk bayi baru lahir.', ['NB', '0-3M'], 'Putih Gading'],
            ['RMP-03', 'Romper', 'Romper Tropis', 75000, 45000, 'Katun Rayon', 'Romper berkerah motif daun tropis yang ringan.', ['6-9M', '9-12M'], 'Navy Motif'],
            ['RMP-04', 'Romper', 'Romper Beruang Berkacamata', 72000, 43000, 'Katun Combed 30s', 'Romper bergambar beruang dengan dasi kupu-kupu.', ['3-6M', '6-9M'], 'Abu Biru'],
        ];

        foreach ($products as [$code, $category, $name, $price, $cost, $bahan, $description, $sizes, $color]) {
            $sku = 'BC-' . $code;
            $photo = 'products/' . strtolower($sku) . '.jpg';
            Storage::disk('public')->put($photo, file_get_contents(__DIR__ . '/images/' . strtolower($sku) . '.jpg'));

            $product = Product::updateOrCreate(['sku' => $sku], [
                'name'            => $name,
                'category'        => $category,
                'price'           => $price,
                'cost_price'      => $cost,
                'min_stock'       => 5,
                'size'            => $sizes[0],
                'color'           => $color,
                'bahan'           => $bahan,
                'deskripsi_bahan' => 'Bahan ' . strtolower($bahan) . ' yang nyaman untuk kulit bayi.',
                'description'     => $description,
                'photo'           => $photo,
            ]);

            foreach ($sizes as $i => $size) {
                $variant = ProductVariant::firstOrCreate(
                    ['sku' => $sku . '-' . ($i + 1)],
                    ['product_id' => $product->id, 'ukuran' => $size, 'warna' => $color]
                );

                // firstOrCreate: menjalankan ulang seeder tidak menimpa stok yang sudah berjalan
                ProductStock::firstOrCreate(['product_variant_id' => $variant->id, 'location_id' => $toko->id], ['quantity' => 12]);
                if ($gudang) {
                    ProductStock::firstOrCreate(['product_variant_id' => $variant->id, 'location_id' => $gudang->id], ['quantity' => 20]);
                }
            }
        }

        // Nama, kategori, warna, dan foto terbaru
        $this->call(ProductPhotoSeeder::class);
    }
}
