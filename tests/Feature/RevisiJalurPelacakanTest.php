<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Location;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RevisiJalurPelacakanTest extends TestCase
{
    use RefreshDatabase;

    private function createProductWithStock(int $qty = 10, int $price = 75000): array
    {
        $location = Location::create([
            'name' => 'Toko Utama ' . uniqid(),
            'code' => 'TKO-' . uniqid(),
            'type' => 'toko',
        ]);

        $product = Product::create([
            'name'       => 'Jumper Katun ' . uniqid(),
            'sku'        => 'BC-TEST-' . uniqid(),
            'category'   => 'Jumper',
            'price'      => $price,
            'cost_price' => 40000,
            'min_stock'  => 2,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku'        => $product->sku . '-VAR',
            'ukuran'     => '3-6M',
            'warna'      => 'Putih',
        ]);

        ProductStock::create([
            'product_variant_id' => $variant->id,
            'location_id'        => $location->id,
            'quantity'           => $qty,
        ]);

        return [$product, $variant];
    }

    private function createOrderForUser(User $user, Product $product, ProductVariant $variant, string $status): Order
    {
        $paymentStatus = match ($status) {
            Order::STATUS_MENUNGGU_VERIFIKASI => Payment::STATUS_MENUNGGU_VERIFIKASI,
            Order::STATUS_DIPROSES,
            Order::STATUS_DIKIRIM,
            Order::STATUS_SELESAI             => Payment::STATUS_LUNAS,
            Order::STATUS_DIBATALKAN          => Payment::STATUS_DITOLAK,
            default                           => Payment::STATUS_BELUM_BAYAR,
        };

        $order = Order::create([
            'user_id'           => $user->id,
            'nomor_pesanan'     => Order::generateNomorPesanan(),
            'tanggal_pesanan'   => now(),
            'total_harga'       => $product->price,
            'alamat_pengiriman' => 'Jl. Anggrek No. 5, Bandung',
            'nama_penerima'     => $user->name,
            'telepon_penerima'  => '081234567890',
            'status_pesanan'    => $status,
        ]);

        OrderItem::create([
            'order_id'           => $order->id,
            'product_variant_id' => $variant->id,
            'product_id'         => $product->id,
            'jumlah'             => 1,
            'harga_satuan'       => $product->price,
            'nama_produk'        => $product->name,
            'varian_label'       => $variant->variant_label,
        ]);

        Payment::create([
            'order_id'          => $order->id,
            'metode_pembayaran' => Payment::METODE_TRANSFER,
            'jumlah_bayar'      => $product->price,
            'status_pembayaran' => $paymentStatus,
        ]);

        $order->recordInitialHistory();

        return $order;
    }

    /**
     * Skenario 1: Kartu "Pesanan Terakhir Anda" tidak tampil jika tidak ada pesanan atau hanya pesanan selesai/dibatalkan.
     */
    public function test_kartu_beranda_tidak_tampil_tanpa_pesanan_aktif(): void
    {
        $user = User::factory()->create();
        [$product, $variant] = $this->createProductWithStock();

        // 1. User tanpa pesanan sama sekali
        $resEmpty = $this->actingAs($user)->get(route('dashboard'));
        $resEmpty->assertOk();
        $resEmpty->assertDontSee('Pesanan Terakhir Anda');

        // 2. User hanya memiliki pesanan selesai & dibatalkan
        $this->createOrderForUser($user, $product, $variant, Order::STATUS_SELESAI);
        $this->createOrderForUser($user, $product, $variant, Order::STATUS_DIBATALKAN);

        $resInactive = $this->actingAs($user)->get(route('dashboard'));
        $resInactive->assertOk();
        $resInactive->assertDontSee('Pesanan Terakhir Anda');
    }

    /**
     * Skenario 2: Kartu "Pesanan Terakhir Anda" tampil untuk semua status pesanan aktif dengan mini stepper dan tombol Lacak Pesanan.
     */
    public function test_kartu_beranda_tampil_untuk_pesanan_aktif(): void
    {
        [$product, $variant] = $this->createProductWithStock();

        foreach (Order::ACTIVE_STATUSES as $status) {
            $user = User::factory()->create();
            $order = $this->createOrderForUser($user, $product, $variant, $status);

            $res = $this->actingAs($user)->get(route('dashboard'));
            $res->assertOk()
                ->assertSee('Pesanan Terakhir Anda')
                ->assertSee('#' . $order->nomor_pesanan)
                ->assertSee($order->status_label)
                ->assertSee('Dibayar')
                ->assertSee('Diproses')
                ->assertSee('Dikirim')
                ->assertSee('Selesai')
                ->assertSee('Lacak Pesanan')
                ->assertSee(route('pesanan.lacak', $order), false);
        }
    }

    /**
     * Skenario 3: Setelah checkout dan setelah unggah bukti bayar, halaman pembayaran menampilkan tombol Lacak Pesanan dan Lihat Riwayat Pembelian.
     */
    public function test_tombol_lacak_dan_riwayat_tampil_setelah_checkout_dan_unggah_bukti(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        [$product, $variant] = $this->createProductWithStock();

        CartItem::create([
            'user_id'            => $user->id,
            'product_variant_id' => $variant->id,
            'jumlah'             => 1,
        ]);

        // 1. Checkout -> redirect ke pesanan.pembayaran
        $checkoutRes = $this->actingAs($user)->post(route('checkout.store'), [
            'nama_penerima'     => 'Bunda Rara',
            'telepon_penerima'  => '081234567890',
            'alamat_pengiriman' => 'Jl. Kenanga No. 10',
            'metode_pembayaran' => Payment::METODE_TRANSFER,
        ]);

        $order = Order::where('user_id', $user->id)->firstOrFail();
        $checkoutRes->assertRedirect(route('pesanan.pembayaran', $order->id));

        $payPageAfterCheckout = $this->actingAs($user)->get(route('pesanan.pembayaran', $order));
        $payPageAfterCheckout->assertOk()
            ->assertSee('Lacak Pesanan')
            ->assertSee('Lihat Riwayat Pembelian')
            ->assertSee(route('pesanan.lacak', $order), false)
            ->assertSee(route('riwayat.index'), false);

        // 2. Unggah bukti pembayaran
        $file = UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg');
        $this->actingAs($user)->post(route('pesanan.uploadBukti', $order), [
            'bukti_bayar' => $file,
        ])->assertRedirect();

        $payPageAfterUpload = $this->actingAs($user)->get(route('pesanan.pembayaran', $order));
        $payPageAfterUpload->assertOk()
            ->assertSee('Lacak Pesanan')
            ->assertSee('Lihat Riwayat Pembelian')
            ->assertSee(route('pesanan.lacak', $order), false)
            ->assertSee(route('riwayat.index'), false);
    }

    /**
     * Skenario 4: Halaman detail pesanan (pesanan.show) memiliki tombol Lacak Pesanan menonjol dan navigasi kembali ke Riwayat Pembelian tanpa link rusak.
     */
    public function test_detail_pesanan_dan_halaman_lacak_memiliki_jalur_dan_navigasi_valid(): void
    {
        $user = User::factory()->create();
        [$product, $variant] = $this->createProductWithStock();
        $order = $this->createOrderForUser($user, $product, $variant, Order::STATUS_DIPROSES);

        // Detail pesanan
        $showRes = $this->actingAs($user)->get(route('pesanan.show', $order));
        $showRes->assertOk()
            ->assertSee('Lacak Pesanan')
            ->assertSee(route('pesanan.lacak', $order), false)
            ->assertSee('Riwayat Pembelian')
            ->assertSee('Kembali ke Riwayat Pembelian')
            ->assertSee(route('riwayat.index'), false);

        // Halaman pelacakan pesanan
        $lacakRes = $this->actingAs($user)->get(route('pesanan.lacak', $order));
        $lacakRes->assertOk()
            ->assertSee('Riwayat Pembelian')
            ->assertSee('Kembali ke Riwayat Pembelian')
            ->assertSee(route('riwayat.index'), false);

        // Riwayat pembelian
        $this->actingAs($user)->get(route('riwayat.index'))->assertOk();
    }

    /**
     * Skenario 5: Dropdown avatar navbar menampilkan "Pesanan Saya", mempertahankan "Riwayat Pembelian", dan badge pesanan aktif muncul/hilang sesuai hitungan.
     */
    public function test_dropdown_navbar_pesanan_saya_dan_badge_pesanan_aktif(): void
    {
        $user = User::factory()->create();
        [$product, $variant] = $this->createProductWithStock();

        // 1. 0 pesanan aktif (walau ada pesanan selesai) -> badge tidak muncul
        $this->createOrderForUser($user, $product, $variant, Order::STATUS_SELESAI);

        $resZero = $this->actingAs($user)->get(route('dashboard'));
        $resZero->assertOk()
            ->assertSee('Pesanan Saya')
            ->assertSee('Riwayat Pembelian')
            ->assertSee(route('riwayat.index'), false)
            ->assertDontSee('id="nav-active-order-badge"', false);

        // 2. Tambah 2 pesanan aktif (menunggu_verifikasi & dikirim) -> badge tampil angka 2
        $this->createOrderForUser($user, $product, $variant, Order::STATUS_MENUNGGU_VERIFIKASI);
        $this->createOrderForUser($user, $product, $variant, Order::STATUS_DIKIRIM);

        $resTwo = $this->actingAs($user)->get(route('dashboard'));
        $resTwo->assertOk()
            ->assertSee('Pesanan Saya')
            ->assertSee('Riwayat Pembelian')
            ->assertSee('id="nav-active-order-badge"', false);

        $this->assertMatchesRegularExpression(
            '/id="nav-active-order-badge"[^>]*>\s*2\s*<\/span>/',
            $resTwo->getContent()
        );
    }
}

