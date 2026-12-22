<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\ProductVariant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RevisiNotifikasiPesananTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create(['name' => 'Admin Sarah']);
        $user->forceFill(['role' => 'admin'])->save();

        return $user;
    }

    private function createProductWithVariant(string $name = 'Jumper Bayi Katun', string $ukuran = '3-6M', int $price = 85000): array
    {
        $location = Location::create([
            'name' => 'Toko Utama ' . uniqid(),
            'code' => 'TKO-' . uniqid(),
            'type' => 'toko',
        ]);

        $product = Product::create([
            'name'       => $name,
            'sku'        => 'BC-TEST-' . uniqid(),
            'category'   => 'Jumper',
            'price'      => $price,
            'cost_price' => 45000,
            'min_stock'  => 2,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku'        => $product->sku . '-VAR',
            'ukuran'     => $ukuran,
            'warna'      => 'Putih',
        ]);

        ProductStock::create([
            'product_variant_id' => $variant->id,
            'location_id'        => $location->id,
            'quantity'           => 20,
        ]);

        return [$product, $variant];
    }

    private function createOrder(
        User $customer,
        Product $product,
        ProductVariant $variant,
        string $status,
        ?Carbon $tanggal = null,
        int $qty = 2,
        string $paymentStatus = Payment::STATUS_MENUNGGU_VERIFIKASI
    ): Order {
        $tanggal = $tanggal ?? now();
        $total = $product->price * $qty;

        $order = Order::create([
            'user_id'           => $customer->id,
            'nomor_pesanan'     => Order::generateNomorPesanan(),
            'tanggal_pesanan'   => $tanggal,
            'total_harga'       => $total,
            'alamat_pengiriman' => 'Jl. Melati No. 12, Bandung',
            'nama_penerima'     => $customer->name,
            'telepon_penerima'  => '081234567890',
            'ongkir'            => 0,
            'status_pesanan'    => $status,
        ]);

        OrderItem::create([
            'order_id'           => $order->id,
            'product_variant_id' => $variant->id,
            'product_id'         => $product->id,
            'jumlah'             => $qty,
            'harga_satuan'       => $product->price,
            'nama_produk'        => $product->name,
            'varian_label'       => $variant->variant_label,
        ]);

        Payment::create([
            'order_id'          => $order->id,
            'metode_pembayaran' => Payment::METODE_TRANSFER,
            'jumlah_bayar'      => $total,
            'status_pembayaran' => $paymentStatus,
        ]);

        return $order;
    }

    /**
     * Skenario 1: Hitungan Order::perluDitangani() hanya menghitung menunggu_verifikasi + diproses.
     */
    public function test_hitungan_pesanan_perlu_ditangani_hanya_status_verifikasi_dan_diproses(): void
    {
        $customer = User::factory()->create();
        [$product, $variant] = $this->createProductWithVariant();

        $this->createOrder($customer, $product, $variant, Order::STATUS_MENUNGGU_PEMBAYARAN);
        $this->createOrder($customer, $product, $variant, Order::STATUS_MENUNGGU_VERIFIKASI);
        $this->createOrder($customer, $product, $variant, Order::STATUS_MENUNGGU_VERIFIKASI);
        $this->createOrder($customer, $product, $variant, Order::STATUS_DIPROSES);
        $this->createOrder($customer, $product, $variant, Order::STATUS_DIKIRIM);
        $this->createOrder($customer, $product, $variant, Order::STATUS_SELESAI);
        $this->createOrder($customer, $product, $variant, Order::STATUS_DIBATALKAN);

        $this->assertSame(3, Order::perluDitangani()->count());
    }

    /**
     * Skenario 2: Badge angka di sidebar muncul di semua halaman admin saat > 0 dan tersembunyi saat 0.
     */
    public function test_badge_sidebar_muncul_dan_hilang_di_semua_halaman_admin(): void
    {
        $admin = $this->admin();
        $customer = User::factory()->create();
        [$product, $variant] = $this->createProductWithVariant();

        $adminUrls = [
            route('admin.dashboard'),
            route('admin.produk.index'),
            route('admin.lokasi.index'),
            route('admin.keuangan.index'),
            route('admin.bi.forecast'),
            route('admin.pesanan.index'),
        ];

        // 1. Saat 0 pesanan perlu ditangani -> badge tersembunyi (class hidden)
        foreach ($adminUrls as $url) {
            $res = $this->actingAs($admin)->get($url);
            $res->assertOk();
            $res->assertSee('id="sidebar-pesanan-badge"', false);
            $this->assertMatchesRegularExpression(
                '/id="sidebar-pesanan-badge"[^>]*class="[^"]*\bhidden\b[^"]*"[^>]*><\/span>/',
                $res->getContent()
            );
        }

        // 2. Tambah 2 pesanan perlu ditangani -> badge tampil angka 2 di semua halaman admin
        $this->createOrder($customer, $product, $variant, Order::STATUS_MENUNGGU_VERIFIKASI);
        $this->createOrder($customer, $product, $variant, Order::STATUS_DIPROSES);

        foreach ($adminUrls as $url) {
            $res = $this->actingAs($admin)->get($url);
            $res->assertOk();
            $this->assertMatchesRegularExpression(
                '/id="sidebar-pesanan-badge"[^>]*class="[^"]*\binline-flex\b[^"]*"[^>]*>2<\/span>/',
                $res->getContent()
            );
        }
    }

    /**
     * Skenario 3: Endpoint JSON notifikasi hanya bisa diakses admin (user biasa 403, tamu redirect login).
     */
    public function test_endpoint_notifikasi_json_hanya_untuk_admin(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create(['name' => 'Bunda Rina']);
        [$product, $variant] = $this->createProductWithVariant();

        $order = $this->createOrder($user, $product, $variant, Order::STATUS_MENUNGGU_VERIFIKASI);

        // Tamu diarahkan ke login
        $this->get(route('admin.pesanan.notifikasi'))->assertRedirect(route('login'));

        // User biasa ditolak 403
        $this->actingAs($user)->getJson(route('admin.pesanan.notifikasi'))->assertForbidden();

        // Admin mendapat JSON count dan daftar terbaru
        $res = $this->actingAs($admin)->getJson(route('admin.pesanan.notifikasi'));
        $res->assertOk()
            ->assertJson([
                'count' => 1,
            ])
            ->assertJsonPath('latest.0.id', $order->id)
            ->assertJsonPath('latest.0.nomor_pesanan', $order->nomor_pesanan)
            ->assertJsonPath('latest.0.nama_pelanggan', 'Bunda Rina')
            ->assertJsonPath('latest.0.url', route('admin.pesanan.show', $order));
    }

    /**
     * Skenario 4: Kartu "Pesanan Perlu Diproses" di dashboard admin (isi, maks 5, empty state, BI tetap ada).
     */
    public function test_kartu_dashboard_admin_dan_empty_state_serta_komponen_bi_utuh(): void
    {
        $admin = $this->admin();
        $customer = User::factory()->create(['name' => 'Ibu Citra']);
        [$product, $variant] = $this->createProductWithVariant();

        // 1. Empty state saat 0 pesanan
        $emptyRes = $this->actingAs($admin)->get(route('admin.dashboard'));
        $emptyRes->assertOk();
        $emptyRes->assertSee('Pesanan Perlu Diproses');
        $emptyRes->assertSee('Tidak ada pesanan yang perlu diproses saat ini.');
        // Komponen BI milik main tetap tampil
        $emptyRes->assertSee('Ringkasan Penjualan');

        // 2. Buat 6 pesanan perlu ditangani -> hanya 5 terbaru yang ditampilkan di kartu dashboard
        $orders = [];
        for ($i = 1; $i <= 6; $i++) {
            $orders[] = $this->createOrder(
                $customer,
                $product,
                $variant,
                Order::STATUS_MENUNGGU_VERIFIKASI,
                now()->subMinutes(60 - $i * 5)
            );
        }

        $res = $this->actingAs($admin)->get(route('admin.dashboard'));
        $res->assertOk();
        $res->assertSee('Pesanan Perlu Diproses');
        $res->assertSee('Ringkasan Penjualan');
        $res->assertSee('Ibu Citra');
        $res->assertSee('Proses');

        // Jumlah total = 6 di badge dashboard
        $res->assertSee('id="dashboard-pending-orders-count"', false);

        // 5 pesanan terbaru muncul, pesanan paling lama (index 0) tidak muncul di kartu
        $res->assertDontSee('#' . $orders[0]->nomor_pesanan);
        for ($i = 1; $i <= 5; $i++) {
            $res->assertSee('#' . $orders[$i]->nomor_pesanan);
            $res->assertSee(route('admin.pesanan.show', $orders[$i]), false);
        }
    }

    /**
     * Skenario 5: Daftar pesanan admin memberi label "Baru" untuk menunggu_verifikasi dan mengurutkan prioritas tindakan di atas.
     */
    public function test_daftar_pesanan_admin_label_baru_dan_urutan_prioritas(): void
    {
        $admin = $this->admin();
        $customer = User::factory()->create();
        [$product, $variant] = $this->createProductWithVariant();

        // Pesanan selesai dibuat paling baru waktunya
        $orderSelesai = $this->createOrder($customer, $product, $variant, Order::STATUS_SELESAI, now());
        // Pesanan diproses
        $orderDiproses = $this->createOrder($customer, $product, $variant, Order::STATUS_DIPROSES, now()->subHour());
        // Pesanan menunggu verifikasi dibuat lebih lama
        $orderBaru = $this->createOrder($customer, $product, $variant, Order::STATUS_MENUNGGU_VERIFIKASI, now()->subHours(2));

        $res = $this->actingAs($admin)->get(route('admin.pesanan.index'));
        $res->assertOk();
        $res->assertSee('Baru');

        // Urutan harus: menunggu_verifikasi -> diproses -> selesai
        $res->assertSeeInOrder([
            '#' . $orderBaru->nomor_pesanan,
            '#' . $orderDiproses->nomor_pesanan,
            '#' . $orderSelesai->nomor_pesanan,
        ]);
    }

    /**
     * Skenario 6: Nota cetak admin & pelanggan, hak akses, dan konten nota lengkap.
     */
    public function test_nota_cetak_admin_dan_pelanggan_serta_otorisasi(): void
    {
        $admin = $this->admin();
        $owner = User::factory()->create(['name' => 'Bunda Dina']);
        $otherUser = User::factory()->create(['name' => 'Bunda Lain']);
        [$product, $variant] = $this->createProductWithVariant('Setelan Katun Organik', '6-9M', 120000);

        $order = $this->createOrder(
            $owner,
            $product,
            $variant,
            Order::STATUS_DIPROSES,
            now(),
            2,
            Payment::STATUS_LUNAS
        );

        // 1. Tamu diarahkan ke login
        $this->get(route('admin.pesanan.nota', $order))->assertRedirect(route('login'));
        $this->get(route('pesanan.nota', $order))->assertRedirect(route('login'));

        // 2. Non-admin tidak boleh buka nota admin (403)
        $this->actingAs($owner)->get(route('admin.pesanan.nota', $order))->assertForbidden();

        // 3. User lain tidak boleh buka nota pelanggan milik owner (403)
        $this->actingAs($otherUser)->get(route('pesanan.nota', $order))->assertForbidden();

        // 4. Owner bisa membuka nota sendiri dengan data lengkap
        $ownerNota = $this->actingAs($owner)->get(route('pesanan.nota', $order));
        $ownerNota->assertOk()
            ->assertSee($order->nomor_pesanan)
            ->assertSee('Bunda Dina')
            ->assertSee('Setelan Katun Organik')
            ->assertSee('6-9M')
            ->assertSee('2')
            ->assertSee(rupiah(240000))
            ->assertSee('Lunas')
            ->assertSee('Cetak Nota')
            ->assertSee('window.print()', false)
            ->assertSee('@media print', false);

        // 5. Admin bisa membuka nota pesanan
        $adminNota = $this->actingAs($admin)->get(route('admin.pesanan.nota', $order));
        $adminNota->assertOk()
            ->assertSee($order->nomor_pesanan)
            ->assertSee('Bunda Dina')
            ->assertSee('Setelan Katun Organik')
            ->assertSee('Cetak Nota');

        // 6. Tombol Cetak Nota tampil pada detail pesanan admin dan pelanggan
        $this->actingAs($admin)->get(route('admin.pesanan.show', $order))
            ->assertOk()
            ->assertSee('Cetak Nota')
            ->assertSee(route('admin.pesanan.nota', $order), false);

        $this->actingAs($owner)->get(route('pesanan.show', $order))
            ->assertOk()
            ->assertSee('Cetak Nota')
            ->assertSee(route('pesanan.nota', $order), false);
    }
}

