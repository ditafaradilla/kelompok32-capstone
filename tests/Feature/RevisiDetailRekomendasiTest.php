<?php

namespace Tests\Feature;

use App\Models\Baby;
use App\Models\Location;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\ProductVariant;
use App\Models\SizeGuide;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RevisiDetailRekomendasiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Skenario 1: Halaman hasil rekomendasi (/panduan-ukuran?usia=...) memuat Detail Produk: bahan, panjang (cm), lebar (cm), dan alasan.
     */
    public function test_halaman_hasil_rekomendasi_memuat_detail_bahan_panjang_lebar_dan_alasan(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('panduan.ukuran', [
            'usia'   => 4,
            'berat'  => 6.5,
            'tinggi' => 63,
        ]));

        $response->assertOk()
            ->assertSee('Hasil Rekomendasi Ukuran')
            ->assertSee('3-6M')
            ->assertSee('Detail Produk')
            ->assertSee('100% Katun Combed 30s')
            ->assertSee('Serat kapas alami halus')
            ->assertSee('33 cm')
            ->assertSee('25 cm')
            ->assertSee('Ukuran 3-6M pas untuk si kecil usia 4 bulan');
    }

    /**
     * Skenario 2: Halaman detail produk menampilkan blok bahan, tabel "Panduan ukuran dan bahan", dan detail di kartu rekomendasi.
     */
    public function test_halaman_detail_produk_menampilkan_tabel_panduan_ukuran_dan_blok_bahan(): void
    {
        $this->seed(DatabaseSeeder::class);

        $bundaSarah = User::where('email', 'bunda.sarah@gmail.com')->firstOrFail();
        $product = Product::where('sku', 'BC-KOS-100')->firstOrFail();

        $response = $this->actingAs($bundaSarah)->get(route('produk.show', $product));

        $response->assertOk()
            ->assertSee('Panduan ukuran dan bahan')
            ->assertSee('100% Katun Combed 30s')
            ->assertSee('Serat kapas alami halus')
            ->assertSee('Panjang (cm)')
            ->assertSee('Lebar (cm)')
            ->assertSee('30 cm')
            ->assertSee('23 cm')
            ->assertSee('33 cm')
            ->assertSee('25 cm')
            ->assertSee('36 cm')
            ->assertSee('27 cm');
    }

    /**
     * Skenario 3: Produk dan ukuran tanpa data detail (nullable) menampilkan "-" dan tidak menimbulkan error.
     */
    public function test_produk_tanpa_data_detail_menampilkan_strip_dan_tidak_error(): void
    {
        $user = User::factory()->create();
        Baby::create([
            'user_id'       => $user->id,
            'nama_bayi'     => 'Baby Koko',
            'tanggal_lahir' => now()->subMonths(4)->toDateString(),
            'jenis_kelamin' => 'laki-laki',
            'berat_badan'   => 6.5,
            'tinggi_badan'  => 63.0,
        ]);

        SizeGuide::create([
            'ukuran'          => '3-6M',
            'usia_min_bulan'  => 3,
            'usia_maks_bulan' => 6,
            'berat_min'       => 5.5,
            'berat_maks'      => 8.0,
            'tinggi_min'      => 58.0,
            'tinggi_maks'     => 68.0,
            'panjang_cm'      => null,
            'lebar_cm'        => null,
        ]);

        $location = Location::create([
            'name' => 'Toko Test',
            'code' => 'TKO-' . uniqid(),
            'type' => 'toko',
        ]);

        $product = Product::create([
            'sku'             => 'BC-NULL-' . uniqid(),
            'name'            => 'Baju Tanpa Detail Bahan',
            'category'        => 'Romper',
            'price'           => 50000,
            'cost_price'      => 25000,
            'min_stock'       => 2,
            'bahan'           => null,
            'deskripsi_bahan' => null,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku'        => $product->sku . '-V1',
            'ukuran'     => '3-6M',
            'warna'      => 'Putih',
        ]);

        ProductStock::create([
            'product_variant_id' => $variant->id,
            'location_id'        => $location->id,
            'quantity'           => 5,
        ]);

        // 1. Halaman detail produk tidak error dan menampilkan "-"
        $detailRes = $this->actingAs($user)->get(route('produk.show', $product));
        $detailRes->assertOk()
            ->assertSee('Panduan ukuran dan bahan')
            ->assertSee('Baju Tanpa Detail Bahan')
            ->assertSee('>-<', false);

        // 2. Halaman hasil rekomendasi tidak error dan menampilkan "-"
        $guideRes = $this->actingAs($user)->get(route('panduan.ukuran', [
            'usia'   => 4,
            'berat'  => 6.5,
            'tinggi' => 63,
        ]));
        $guideRes->assertOk()
            ->assertSee('Baju Tanpa Detail Bahan')
            ->assertSee('Detail Produk');
    }

    /**
     * Skenario 4: DatabaseSeeder mengisi panjang_cm, lebar_cm pada size_guides dan bahan pada produk.
     */
    public function test_seeder_mengisi_panjang_lebar_dan_bahan_realistis(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('size_guides', [
            'ukuran'     => '3-6M',
            'panjang_cm' => 33,
            'lebar_cm'   => 25,
        ]);

        $this->assertDatabaseHas('products', [
            'sku'   => 'BC-BDG-400',
            'bahan' => '70% Katun Bambu + 30% Katun Organik',
        ]);
    }
}
