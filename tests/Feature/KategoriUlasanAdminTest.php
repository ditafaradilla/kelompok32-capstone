<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KategoriUlasanAdminTest extends TestCase
{
    use RefreshDatabase;

    private function product(string $name, string $category): Product
    {
        return Product::create([
            'name' => $name, 'sku' => 'T-' . uniqid(), 'category' => $category,
            'price' => 50000, 'cost_price' => 20000, 'min_stock' => 1,
        ]);
    }

    public function test_katalog_pelanggan_hanya_menampilkan_empat_kategori(): void
    {
        $this->product('Barang Romper', 'Romper');
        $this->product('Barang Bedong', 'Bedong');

        $this->actingAs(User::factory()->create())
            ->get(route('produk.index'))
            ->assertOk()
            ->assertSee('Barang Romper')
            ->assertDontSee('Barang Bedong');
    }

    public function test_admin_membalas_ulasan_dan_balasan_tampil_di_detail_produk(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'user']);
        $product = $this->product('Barang Jumper', 'Jumper');
        $review = Review::create(['user_id' => $customer->id, 'product_id' => $product->id, 'rating' => 4, 'ulasan' => 'Bagus']);

        $this->actingAs($admin)->get(route('admin.katalog.index'))->assertOk()->assertSee('1 belum dibalas');
        $this->actingAs($admin)->get(route('admin.katalog.show', $product))->assertOk()->assertSee('Bagus');
        $this->actingAs($admin)->put(route('admin.ulasan.balas', $review), ['balasan' => 'Terima kasih Bunda'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Terima kasih Bunda', $review->fresh()->balasan);
        $this->actingAs($customer)->get(route('produk.show', $product))->assertSee('Terima kasih Bunda');
    }

    public function test_pelanggan_tidak_bisa_membalas_ulasan(): void
    {
        $customer = User::factory()->create(['role' => 'user']);
        $product = $this->product('Barang Piyama', 'Piyama');
        $review = Review::create(['user_id' => $customer->id, 'product_id' => $product->id, 'rating' => 5]);

        $this->actingAs($customer)->put(route('admin.ulasan.balas', $review), ['balasan' => 'x']);

        $this->assertNull($review->fresh()->balasan);
    }
}
