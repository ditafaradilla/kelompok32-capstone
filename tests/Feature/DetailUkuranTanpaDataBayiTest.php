<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SizeGuide;
use App\Models\User;
use Database\Seeders\SizeGuideSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DetailUkuranTanpaDataBayiTest extends TestCase
{
    use RefreshDatabase;

    public function test_detail_ukuran_tampil_walau_data_bayi_belum_diisi(): void
    {
        $this->seed(SizeGuideSeeder::class);
        $guide = SizeGuide::orderBy('id')->firstOrFail();
        $product = Product::create([
            'name' => 'Romper Uji', 'sku' => 'UJI-' . uniqid(), 'category' => 'Romper',
            'price' => 50000, 'cost_price' => 30000, 'min_stock' => 1, 'bahan' => 'Katun Uji',
        ]);
        ProductVariant::create(['product_id' => $product->id, 'sku' => $product->sku . '-1', 'ukuran' => $guide->ukuran, 'warna' => 'Biru']);

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->get(route('produk.show', $product))
            ->assertOk()
            ->assertSee('Isi data bayi untuk mendapat rekomendasi ukuran')
            ->assertSee("Detail Produk ({$guide->ukuran})")
            ->assertSee('Katun Uji')
            ->assertSee($guide->panjang_cm . ' cm')
            ->assertDontSee('Ukuran Disarankan');
    }
}
