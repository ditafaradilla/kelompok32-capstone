<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use App\Services\BazaarStockEstimator;
use App\Services\SalesAnalytics;
use App\Services\SalesForecast;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'admin'])->save();

        return $user;
    }

    private function trx(string $date, string $type, string $category, int $amount, string $status = 'lunas', ?string $event = null, ?string $loc = null, ?int $qty = null): void
    {
        Transaction::create([
            'transaction_date' => $date, 'type' => $type, 'category' => $category, 'amount' => $amount,
            'payment_status' => $status, 'event_name' => $event, 'event_location' => $loc, 'quantity' => $qty,
        ]);
    }

    public function test_beranda_admin_menampilkan_analisis_dan_halaman_prediksi_terbuka(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin/analisis/forecast')->assertOk();

        // Beranda memakai route lama milik kelompok; komponen analisis harus ikut tampil untuk admin
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->assertSee('Ringkasan Penjualan');
    }

    public function test_user_biasa_ditolak_di_halaman_prediksi_dan_tidak_melihat_analisis_di_beranda(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'user'])->save();

        $this->actingAs($user)->get('/admin/analisis/forecast')->assertForbidden();
        $this->actingAs($user)->get('/admin/dashboard')->assertDontSee('Ringkasan Penjualan');
    }

    public function test_kpi_hanya_menghitung_penjualan_lunas_dan_pertumbuhan(): void
    {
        $this->trx('2026-10-15', 'income', 'Penjualan Online', 1000000);
        $this->trx('2026-10-15', 'income', 'Pemasukan Lainnya', 500000);                 // bukan penjualan
        $this->trx('2026-10-16', 'income', 'Penjualan Online', 700000, 'belum_lunas');   // belum lunas
        $this->trx('2026-10-05', 'income', 'Penjualan Online', 800000);                  // periode sebelumnya

        $kpi = app(SalesAnalytics::class)->kpi('2026-10-11', '2026-10-20');

        $this->assertSame(1000000, $kpi['total']);
        $this->assertSame(1, $kpi['count']);
        $this->assertSame(800000, $kpi['previous_total']);
        $this->assertSame(25.0, $kpi['growth']);
    }

    public function test_laba_bazar_dan_jumlah_transaksi_penjualan(): void
    {
        $this->trx('2026-10-10', 'income', 'Penjualan Bazar', 5000000, 'lunas', 'Bazar X');
        $this->trx('2026-10-11', 'income', 'Penjualan Bazar', 1000000, 'lunas', 'Bazar X');
        $this->trx('2026-10-09', 'expense', 'Biaya Bazar (Sewa dan Operasional)', 1500000, 'belum_lunas', 'Bazar X');

        $row = app(SalesAnalytics::class)->bazaarPerformance('2026-10-01', '2026-10-31')->first();

        $this->assertSame('Bazar X', $row->name);
        $this->assertSame(2, $row->sales_count);
        $this->assertSame(6000000, $row->income);
        $this->assertSame(4500000, $row->profit); // Laba = 6.000.000 - 1.500.000
    }

    public function test_tren_mingguan_untuk_line_chart(): void
    {
        $this->trx('2026-10-13', 'income', 'Penjualan Online', 100000); // Selasa minggu 12 Okt
        $this->trx('2026-10-15', 'income', 'Penjualan Online', 200000); // minggu yang sama
        $this->trx('2026-10-20', 'income', 'Penjualan Online', 50000);  // minggu berikutnya

        $trend = app(SalesAnalytics::class)->trend('2026-10-12', '2026-10-25', 'mingguan');

        $this->assertSame([300000, 50000], $trend['values']);
    }

    public function test_prediksi_memakai_rata_rata_4_minggu_dan_tren(): void
    {
        $f = app(SalesForecast::class);

        // 8 minggu: 4 minggu awal 100.000, 4 minggu terakhir 200.000
        $h = ['values' => [100000, 100000, 100000, 100000, 200000, 200000, 200000, 200000]];
        $r = $f->build($h);

        $this->assertSame(200000, $r['per_week']);
        $this->assertSame(400000, $r['horizons'][2]['total']);
        $this->assertSame(800000, $r['horizons'][4]['total']);
        $this->assertSame('naik', $r['trend']['direction']);
        $this->assertSame(100.0, $r['trend']['percent']);
    }

    public function test_prediksi_4_minggu_ditolak_jika_data_kurang_dari_8_minggu(): void
    {
        $r = app(SalesForecast::class)->build(['values' => [100, 100, 100, 100, 100, 100]]);

        $this->assertNotNull($r['horizons'][2]);
        $this->assertNull($r['horizons'][4]);
        $this->assertNull($r['trend']['direction']); // tren butuh minimal 8 minggu
    }

    public function test_stok_bazar_tidak_dibuat_jika_bazar_kurang_dari_2(): void
    {
        $this->trx('2026-09-10', 'income', 'Penjualan Bazar', 3000000, 'lunas', 'Bazar A', 'Bandung', 50);

        $svc    = app(BazaarStockEstimator::class);
        $result = $svc->estimate($svc->pastEvents('Bandung'), 2);

        $this->assertFalse($result['ok']);
    }

    public function test_stok_bazar_dari_rata_rata_per_hari_plus_cadangan(): void
    {
        // Bazar A: 2 hari, Rp 6.000.000, 100 pcs | Bazar B: 1 hari, Rp 3.000.000, 50 pcs | lokasi sama
        $this->trx('2026-09-10', 'income', 'Penjualan Bazar', 3500000, 'lunas', 'Bazar A', 'Bandung', 60);
        $this->trx('2026-09-11', 'income', 'Penjualan Bazar', 2500000, 'lunas', 'Bazar A', 'Bandung', 40);
        $this->trx('2026-09-20', 'income', 'Penjualan Bazar', 3000000, 'lunas', 'Bazar B', 'Bandung', 50);
        $this->trx('2026-09-25', 'income', 'Penjualan Bazar', 9000000, 'lunas', 'Bazar C', 'Jakarta', 150); // lokasi lain, tidak ikut

        $svc = app(BazaarStockEstimator::class);
        $r   = $svc->estimate($svc->pastEvents('Bandung'), 2);

        $this->assertTrue($r['ok']);
        $this->assertSame(2, $r['count']);
        $this->assertSame(3, $r['total_days']);              // 2 + 1 hari
        $this->assertSame(3000000, $r['sales_per_day']);     // 9.000.000 / 3 hari
        $this->assertSame(6000000, $r['expected_sales']);    // x 2 hari
        $this->assertSame(7200000, $r['target_sales']);      // + 20%
        $this->assertEqualsWithDelta(50.0, $r['pcs_per_day'], 0.01); // 150 pcs / 3 hari
        $this->assertSame(100, $r['expected_pcs']);
        $this->assertSame(120, $r['target_pcs']);
    }

    public function test_jumlah_barang_tidak_dihitung_jika_belum_dicatat(): void
    {
        $this->trx('2026-09-10', 'income', 'Penjualan Bazar', 3000000, 'lunas', 'Bazar A', 'Bandung', null);
        $this->trx('2026-09-20', 'income', 'Penjualan Bazar', 3000000, 'lunas', 'Bazar B', 'Bandung', null);

        $svc = app(BazaarStockEstimator::class);
        $r   = $svc->estimate($svc->pastEvents('Bandung'), 1);

        $this->assertTrue($r['ok']);
        $this->assertNull($r['target_pcs']);   // tidak mengarang angka pcs
    }
}