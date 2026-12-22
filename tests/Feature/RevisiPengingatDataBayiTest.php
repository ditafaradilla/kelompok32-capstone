<?php

namespace Tests\Feature;

use App\Models\Baby;
use App\Models\Location;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\ProductVariant;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\SizeGuideSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RevisiPengingatDataBayiTest extends TestCase
{
    use RefreshDatabase;

    private function createProduct(): Product
    {
        $location = Location::create([
            'name' => 'Toko Test ' . uniqid(),
            'code' => 'TKO-' . uniqid(),
            'type' => 'toko',
        ]);

        $product = Product::create([
            'sku'        => 'BC-TST-' . uniqid(),
            'name'       => 'Jumper Organik Test',
            'category'   => 'Jumper',
            'price'      => 75000,
            'cost_price' => 40000,
            'min_stock'  => 2,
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
            'quantity'           => 10,
        ]);

        return $product;
    }

    /**
     * Skenario 1: Pengingat muncul jika data bayi diperbarui lebih dari 30 hari lalu.
     */
    public function test_pengingat_muncul_jika_data_lebih_dari_30_hari(): void
    {
        $this->seed(SizeGuideSeeder::class);

        $user = User::factory()->create();
        $product = $this->createProduct();

        $baby = Baby::create([
            'user_id'       => $user->id,
            'nama_bayi'     => 'Adiba',
            'tanggal_lahir' => Carbon::now()->subMonths(4)->toDateString(),
            'jenis_kelamin' => 'perempuan',
            'berat_badan'   => 6.5,
            'tinggi_badan'  => 63.0,
        ]);

        Baby::withoutTimestamps(function () use ($baby) {
            $baby->forceFill(['updated_at' => Carbon::now()->subDays(35)])->saveQuietly();
        });

        $baby->refresh();
        $this->assertTrue($baby->adaPengingat());
        $this->assertStringContainsString('Data Adiba terakhir diperbarui 35 hari lalu', $baby->pesanPengingat());

        // Beranda user menampilkan banner pengingat + tombol aksi + badge navbar
        $homeRes = $this->actingAs($user)->get(route('dashboard'));
        $homeRes->assertOk()
            ->assertSee('Data Adiba terakhir diperbarui 35 hari lalu')
            ->assertSee('Perbarui Data Bayi')
            ->assertSee('Ingatkan Nanti')
            ->assertSee('id="nav-avatar-baby-reminder-dot"', false)
            ->assertSee('id="nav-dropdown-baby-badge"', false);

        // Detail produk menampilkan pengingat kecil di kartu rekomendasi
        $detailRes = $this->actingAs($user)->get(route('produk.show', $product));
        $detailRes->assertOk()
            ->assertSee('Data Adiba terakhir diperbarui 35 hari lalu')
            ->assertSee('Perbarui Data Bayi');
    }

    /**
     * Skenario 2: Pengingat tidak muncul jika data bayi baru diperbarui.
     */
    public function test_pengingat_tidak_muncul_jika_baru_diperbarui(): void
    {
        $this->seed(SizeGuideSeeder::class);

        $user = User::factory()->create();
        $product = $this->createProduct();

        $baby = Baby::create([
            'user_id'       => $user->id,
            'nama_bayi'     => 'Nathan',
            'tanggal_lahir' => Carbon::now()->subMonths(4)->toDateString(),
            'jenis_kelamin' => 'laki-laki',
            'berat_badan'   => 6.5,
            'tinggi_badan'  => 63.0,
        ]);

        $this->assertFalse($baby->adaPengingat());
        $this->assertEmpty($baby->perluDiperbarui());

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Pembaruan Data Nathan Diperlukan')
            ->assertDontSee('Ingatkan Nanti')
            ->assertDontSee('id="nav-avatar-baby-reminder-dot"', false);

        $this->actingAs($user)->get(route('produk.show', $product))
            ->assertOk()
            ->assertDontSee('terakhir diperbarui');
    }

    /**
     * Skenario 3: Pengingat muncul jika usia bayi saat ini sudah masuk ukuran berikutnya (Alasan B) walau < 30 hari.
     */
    public function test_pengingat_muncul_jika_usia_masuk_ukuran_berikutnya(): void
    {
        $this->seed(SizeGuideSeeder::class);

        $user = User::factory()->create();

        // Bayi lahir 7 bulan lalu; 20 hari lalu usianya 6 bulan (ukuran 3-6M),
        // sekarang usianya 7 bulan (ukuran naik ke 6-9M)
        $baby = Baby::create([
            'user_id'       => $user->id,
            'nama_bayi'     => 'Kenzo',
            'tanggal_lahir' => Carbon::now()->subMonths(7)->toDateString(),
            'jenis_kelamin' => 'laki-laki',
            'berat_badan'   => 7.2,
            'tinggi_badan'  => 66.0,
        ]);

        Baby::withoutTimestamps(function () use ($baby) {
            $baby->forceFill(['updated_at' => Carbon::now()->subDays(20)])->saveQuietly();
        });

        $baby->refresh();
        $reasons = $baby->perluDiperbarui();

        $this->assertCount(1, $reasons);
        $this->assertSame('ukuran_berubah', $reasons[0]['kode']);
        $this->assertSame('6-9M', $reasons[0]['ukuran']);
        $this->assertStringContainsString('Kenzo sudah masuk usia ukuran 6-9M', $reasons[0]['pesan']);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Kenzo sudah masuk usia ukuran 6-9M; perbarui berat dan tinggi agar rekomendasi tetap akurat');
    }

    /**
     * Skenario 4: "Ingatkan Nanti" menyembunyikan pengingat 7 hari dan hanya bisa dilakukan oleh pemilik bayi (403 untuk user lain).
     */
    public function test_ingatkan_nanti_menunda_7_hari_dan_otorisasi_pemilik(): void
    {
        $this->seed(SizeGuideSeeder::class);

        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $baby = Baby::create([
            'user_id'       => $owner->id,
            'nama_bayi'     => 'Adiba',
            'tanggal_lahir' => Carbon::now()->subMonths(4)->toDateString(),
            'jenis_kelamin' => 'perempuan',
            'berat_badan'   => 6.5,
            'tinggi_badan'  => 63.0,
        ]);

        Baby::withoutTimestamps(function () use ($baby) {
            $baby->forceFill(['updated_at' => Carbon::now()->subDays(35)])->saveQuietly();
        });

        // 1. User lain tidak boleh menunda pengingat bayi milik owner (403)
        $this->actingAs($otherUser)
            ->post(route('bayi.snooze', $baby))
            ->assertForbidden();

        // 2. Pemilik menekan "Ingatkan Nanti" -> ditunda 7 hari, pengingat langsung hilang
        $this->actingAs($owner)
            ->post(route('bayi.snooze', $baby))
            ->assertRedirect();

        $baby->refresh();
        $this->assertNotNull($baby->pengingat_ditunda_sampai);
        $this->assertTrue($baby->pengingat_ditunda_sampai->greaterThan(Carbon::now()->addDays(6)));
        $this->assertFalse($baby->adaPengingat());

        $this->actingAs($owner)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Data Adiba terakhir diperbarui');
    }

    /**
     * Skenario 5: Memperbarui data bayi menghapus penundaan dan menghilangkan pengingat.
     */
    public function test_memperbarui_data_bayi_menghapus_pengingat(): void
    {
        $this->seed(SizeGuideSeeder::class);

        $user = User::factory()->create();

        $baby = Baby::create([
            'user_id'       => $user->id,
            'nama_bayi'     => 'Adiba',
            'tanggal_lahir' => Carbon::now()->subMonths(4)->toDateString(),
            'jenis_kelamin' => 'perempuan',
            'berat_badan'   => 6.5,
            'tinggi_badan'  => 63.0,
        ]);

        Baby::withoutTimestamps(function () use ($baby) {
            $baby->forceFill([
                'updated_at'               => Carbon::now()->subDays(35),
                'pengingat_ditunda_sampai' => Carbon::now()->addDays(5),
            ])->saveQuietly();
        });

        $this->actingAs($user)->put(route('bayi.update', $baby), [
            'nama_bayi'     => 'Adiba',
            'tanggal_lahir' => Carbon::now()->subMonths(4)->toDateString(),
            'jenis_kelamin' => 'perempuan',
            'berat_badan'   => 6.9,
            'tinggi_badan'  => 64.5,
        ])->assertRedirect(route('profile.edit'));

        $baby->refresh();
        $this->assertNull($baby->pengingat_ditunda_sampai);
        $this->assertFalse($baby->adaPengingat());

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Pembaruan Data Adiba Diperlukan');
    }

    /**
     * Skenario 6: Pelanggan tanpa bayi melihat ajakan lembut "Tambahkan data bayi" di beranda tanpa error.
     */
    public function test_pelanggan_tanpa_bayi_melihat_ajakan_tambah_data_bayi(): void
    {
        $this->seed(SizeGuideSeeder::class);

        $user = User::factory()->create();

        $res = $this->actingAs($user)->get(route('dashboard'));
        $res->assertOk()
            ->assertSee('Tambahkan data bayi')
            ->assertDontSee('Ingatkan Nanti')
            ->assertDontSee('id="nav-avatar-baby-reminder-dot"', false);
    }
}
