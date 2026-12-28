<?php

namespace Tests\Feature;

use App\Models\Baby;
use App\Models\CartItem;
use App\Models\Location;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\ProductVariant;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Review;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HapusDataTerhubungTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $pembeli;
    private Product $produk;
    private ProductVariant $varian;
    private Location $lokasi;
    private Order $pesanan;
    private PurchaseOrder $po;
    private Review $ulasan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->pembeli = User::factory()->create(['role' => 'user']);
        $this->lokasi = Location::create(['name' => 'Stok', 'code' => 'WEB-01', 'type' => 'toko']);
        $this->produk = Product::create([
            'name' => 'test', 'sku' => 'BC-UJI-1', 'category' => 'Jumper',
            'price' => 50000, 'cost_price' => 30000, 'min_stock' => 1,
        ]);
        $this->varian = ProductVariant::create(['product_id' => $this->produk->id, 'sku' => 'BC-UJI-1-1', 'ukuran' => '0-3M', 'warna' => 'Biru']);
        ProductStock::create(['product_variant_id' => $this->varian->id, 'location_id' => $this->lokasi->id, 'quantity' => 10]);

        $this->pesanan = Order::create([
            'user_id' => $this->pembeli->id, 'nomor_pesanan' => 'BC-UJI-0001', 'tanggal_pesanan' => now(),
            'total_harga' => 50000, 'alamat_pengiriman' => 'Jl. Uji', 'nama_penerima' => 'Uji',
            'telepon_penerima' => '081', 'status_pesanan' => Order::STATUS_SELESAI,
        ]);
        $item = OrderItem::create([
            'order_id' => $this->pesanan->id, 'product_variant_id' => $this->varian->id, 'product_id' => $this->produk->id,
            'jumlah' => 1, 'harga_satuan' => 50000, 'nama_produk' => 'test', 'varian_label' => '0-3M / Biru',
        ]);
        Payment::create(['order_id' => $this->pesanan->id, 'metode_pembayaran' => Payment::METODE_QRIS, 'jumlah_bayar' => 50000, 'status_pembayaran' => Payment::STATUS_LUNAS]);

        $supplier = Supplier::create(['name' => 'Pemasok']);
        $this->po = PurchaseOrder::create([
            'po_number' => 'PO-UJI-1', 'supplier_id' => $supplier->id, 'target_location_id' => $this->lokasi->id,
            'order_date' => now()->toDateString(), 'status' => 'pending', 'total_amount' => 30000,
        ]);
        PurchaseOrderItem::create([
            'purchase_order_id' => $this->po->id, 'product_id' => $this->produk->id, 'product_variant_id' => $this->varian->id,
            'quantity_ordered' => 1, 'quantity_received' => 0, 'unit_cost' => 30000, 'subtotal' => 30000,
        ]);

        $this->ulasan = Review::create(['user_id' => $this->pembeli->id, 'product_id' => $this->produk->id, 'order_item_id' => $item->id, 'rating' => 5]);
        CartItem::create(['user_id' => $this->pembeli->id, 'product_variant_id' => $this->varian->id, 'jumlah' => 1]);
    }

    public function test_produk_yang_pernah_dipesan_bisa_dihapus_dan_riwayat_tetap_utuh(): void
    {
        $this->actingAs($this->admin)->delete(route('admin.produk.destroy', $this->produk->id))
            ->assertRedirect(route('admin.produk.index'))->assertSessionHas('success');

        $this->assertSoftDeleted($this->produk);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseCount('purchase_order_items', 1);
        $this->assertDatabaseCount('reviews', 1);
        $this->assertDatabaseCount('carts', 0);

        // Semua halaman yang menyentuh produk itu tetap terbuka
        foreach ([
            route('admin.dashboard'), route('admin.produk.index'), route('admin.lokasi.index'),
            route('admin.pemesanan.index'), route('admin.pemesanan.create'), route('admin.pemesanan.show', $this->po->id),
            route('admin.penerimaan.index'), route('admin.penerimaan.show', $this->po->id),
            route('admin.pesanan.index'), route('admin.pesanan.show', $this->pesanan->id),
            route('admin.katalog.index'), route('admin.bi.forecast'), route('admin.bi.bazar'),
        ] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
        foreach ([
            route('dashboard'), route('produk.index'), route('keranjang.index'), route('riwayat.index'),
            route('pesanan.show', $this->pesanan->id), route('pesanan.lacak', $this->pesanan->id), route('pesanan.nota', $this->pesanan->id),
        ] as $url) {
            $this->actingAs($this->pembeli)->get($url)->assertOk();
        }

        // Tidak bisa dibeli atau diulas lagi
        $this->actingAs($this->pembeli)->get(route('produk.show', $this->produk->id))->assertNotFound();
        $this->actingAs($this->pembeli)->post(route('keranjang.store'), ['product_variant_id' => $this->varian->id, 'jumlah' => 1]);
        $this->assertDatabaseCount('carts', 0);
        $this->actingAs($this->pembeli)->get(route('ulasan.edit', $this->ulasan))->assertRedirect(route('riwayat.index'));
    }

    public function test_sku_produk_yang_dihapus_bisa_dipakai_lagi(): void
    {
        $this->actingAs($this->admin)->delete(route('admin.produk.destroy', $this->produk->id));

        $this->actingAs($this->admin)->post(route('admin.produk.store'), $this->isian(['sku' => 'BC-UJI-1']))
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.produk.index'));
        $this->assertSame(1, Product::where('sku', 'BC-UJI-1')->count());
    }

    public function test_varian_yang_pernah_dipesan_tidak_bisa_dihapus_lewat_edit(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.produk.update', $this->produk->id), $this->isian(['sku' => 'BC-UJI-1', 'variants' => [['ukuran' => '3-6M', 'warna' => 'Merah']]]))
            ->assertSessionHasErrors('variants');

        $this->assertDatabaseHas('product_variants', ['id' => $this->varian->id]);
        $this->assertDatabaseCount('product_variants', 1);
    }

    public function test_varian_kembar_dan_sku_bentrok_jadi_pesan_bukan_error(): void
    {
        $kembar = [['ukuran' => '0-3M', 'warna' => 'Hijau'], ['ukuran' => '0-3M', 'warna' => 'Hijau']];
        $this->actingAs($this->admin)->post(route('admin.produk.store'), $this->isian(['variants' => $kembar]))
            ->assertSessionHasErrors('variants');

        $this->actingAs($this->admin)->post(route('admin.produk.store'), $this->isian(['variants' => [['sku' => 'BC-UJI-1-1', 'ukuran' => 'NB']]]))
            ->assertSessionHasErrors('variants');

        $this->assertDatabaseCount('products', 1);
    }

    public function test_hapus_transaksi_data_bayi_ulasan_dan_keranjang_aman(): void
    {
        $trx = Transaction::create(['transaction_date' => now()->toDateString(), 'type' => 'income', 'category' => 'Penjualan Online', 'amount' => 1000, 'payment_status' => 'lunas', 'reference' => 'BC-UJI-0001']);
        $bayi = Baby::create(['user_id' => $this->pembeli->id, 'nama_bayi' => 'A', 'tanggal_lahir' => now()->subMonths(3), 'jenis_kelamin' => 'perempuan', 'berat_badan' => 6, 'tinggi_badan' => 60]);

        $this->actingAs($this->admin)->delete(route('admin.keuangan.destroy', $trx))->assertSessionHas('success');
        $this->actingAs($this->pembeli)->delete(route('bayi.destroy', $bayi))->assertRedirect();
        $this->actingAs($this->pembeli)->delete(route('ulasan.destroy', $this->ulasan))->assertRedirect();
        $this->actingAs($this->pembeli)->delete(route('keranjang.destroy', CartItem::first()))->assertRedirect();
        $this->actingAs($this->pembeli)->delete(route('keranjang.clear'))->assertRedirect();

        $this->assertDatabaseCount('babies', 0);
        $this->assertDatabaseCount('reviews', 0);
    }

    private function isian(array $ubah = []): array
    {
        return array_merge([
            'name' => 'Produk Baru', 'category' => 'Jumper', 'price' => 1000, 'min_stock' => 1,
            'variants' => [['ukuran' => '0-3M', 'warna' => 'Putih']],
        ], $ubah);
    }
}
