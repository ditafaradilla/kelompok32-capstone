<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Memasang foto pakaian (tanpa bayi) ke produk contoh. Hanya kolom foto yang diubah,
 * nama, harga, dan stok tidak disentuh. Foto yang sama dipakai katalog dan admin.
 * Jalankan: php artisan db:seed --class=ProductPhotoSeeder
 */
class ProductPhotoSeeder extends Seeder
{
    public function run(): void
    {
        foreach (glob(__DIR__ . '/images/bc-*.jpg') as $file) {
            $product = Product::where('sku', strtoupper(basename($file, '.jpg')))->first();
            if (! $product) {
                continue;
            }

            $path = 'products/' . basename($file);
            Storage::disk('public')->put($path, file_get_contents($file));
            $product->update(['photo' => $path]);
        }
    }
}
