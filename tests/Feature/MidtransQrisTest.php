<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransQrisTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.midtrans.server_key' => 'kunci-tes', 'services.midtrans.is_production' => false]);
    }

    private function order(): Order
    {
        $order = Order::create([
            'user_id' => User::factory()->create(['role' => 'user'])->id,
            'nomor_pesanan' => 'BC-TES-0001', 'tanggal_pesanan' => now(), 'total_harga' => 50000,
            'alamat_pengiriman' => 'Jl. Tes', 'nama_penerima' => 'Tes', 'telepon_penerima' => '0800',
            'ongkir' => 0, 'status_pesanan' => Order::STATUS_MENUNGGU_PEMBAYARAN,
        ]);
        $order->payment()->create([
            'metode_pembayaran' => Payment::METODE_QRIS, 'jumlah_bayar' => 50000,
            'status_pembayaran' => Payment::STATUS_BELUM_BAYAR,
        ]);

        return $order;
    }

    private function notification(Order $order, string $key = 'kunci-tes'): array
    {
        $data = [
            'order_id' => $order->payment->fresh()->midtrans_order_id, 'status_code' => '200',
            'gross_amount' => '50000.00', 'transaction_status' => 'settlement', 'fraud_status' => 'accept',
        ];
        $data['signature_key'] = hash('sha512', $data['order_id'] . '200' . '50000.00' . $key);

        return $data;
    }

    public function test_halaman_pembayaran_menampilkan_qris_dari_midtrans(): void
    {
        Http::fake(['*/v2/charge' => Http::response([
            'status_code' => '201',
            'actions' => [['name' => 'generate-qr-code', 'url' => 'https://api.sandbox.midtrans.com/v2/qris/abc/qr-code']],
        ])]);
        $order = $this->order();

        $this->actingAs($order->user)->get(route('pesanan.pembayaran', $order))
            ->assertOk()
            ->assertSee('https://api.sandbox.midtrans.com/v2/qris/abc/qr-code', false)
            ->assertDontSee('Unggah')
            ->assertSee('Alamat gambar QR')
            ->assertSee('Sisa waktu pembayaran');

        Http::assertSent(fn ($r) => $r['payment_type'] === 'qris' && $r['transaction_details']['gross_amount'] === 50000);
    }

    public function test_notifikasi_lunas_langsung_dikemas_dan_dicatat_sekali(): void
    {
        $order = $this->order();
        $order->payment->update(['midtrans_order_id' => 'BC-TES-0001-1']);

        $this->postJson(route('midtrans.notifikasi'), $this->notification($order))->assertOk();
        $this->postJson(route('midtrans.notifikasi'), $this->notification($order))->assertOk();

        $this->assertSame(Order::STATUS_DIPROSES, $order->fresh()->status_pesanan);
        $this->assertSame('Dikemas', $order->fresh()->status_label);
        $this->assertSame(Payment::STATUS_LUNAS, $order->payment->fresh()->status_pembayaran);
        $this->assertSame(1, Transaction::where('reference', 'BC-TES-0001')->count());
    }

    public function test_notifikasi_dengan_signature_palsu_ditolak(): void
    {
        $order = $this->order();
        $order->payment->update(['midtrans_order_id' => 'BC-TES-0001-1']);

        $this->postJson(route('midtrans.notifikasi'), $this->notification($order, 'kunci-salah'))->assertForbidden();

        $this->assertSame(Order::STATUS_MENUNGGU_PEMBAYARAN, $order->fresh()->status_pesanan);
    }

    public function test_cek_status_menandai_lunas_tanpa_webhook(): void
    {
        $order = $this->order();
        $order->payment->update(['midtrans_order_id' => 'BC-TES-0001-1', 'qr_url' => 'https://contoh.test/qr']);
        Http::fake(['*/status' => Http::response([
            'transaction_status' => 'settlement', 'fraud_status' => 'accept', 'gross_amount' => '50000.00',
        ])]);

        $this->actingAs($order->user)->getJson(route('pesanan.statusPembayaran', $order))
            ->assertOk()->assertJson(['berubah' => true]);

        $this->assertSame(Order::STATUS_DIPROSES, $order->fresh()->status_pesanan);
    }

    public function test_simulasi_hanya_aktif_tanpa_server_key(): void
    {
        $order = $this->order();

        // Server Key terisi: tombol simulasi tidak boleh bisa dipakai
        $this->actingAs($order->user)->post(route('pesanan.simulasiBayar', $order))->assertNotFound();

        config(['services.midtrans.server_key' => '']);
        $this->actingAs($order->user)->get(route('pesanan.pembayaran', $order))->assertSee('Simulasikan Sudah Bayar');
        $this->actingAs($order->user)->post(route('pesanan.simulasiBayar', $order));

        $this->assertSame(Order::STATUS_DIPROSES, $order->fresh()->status_pesanan);
    }

    public function test_pesanan_belum_dibayar_lewat_sehari_batal_otomatis(): void
    {
        $order = $this->order();

        $this->travel(23)->hours();
        Order::batalkanKedaluwarsa();
        $this->assertSame(Order::STATUS_MENUNGGU_PEMBAYARAN, $order->fresh()->status_pesanan);

        $this->travel(2)->hours();
        Order::batalkanKedaluwarsa();
        $this->assertSame(Order::STATUS_DIBATALKAN, $order->fresh()->status_pesanan);
        $this->assertNull($order->histories()->reorder()->latest('id')->first()->changed_by);
    }

    public function test_pesanan_lewat_batas_tapi_sudah_dibayar_tidak_dibatalkan(): void
    {
        $order = $this->order();
        $order->payment->update(['midtrans_order_id' => 'BC-TES-0001-1', 'qr_url' => 'https://contoh.test/qr']);
        Http::fake(['*/status' => Http::response(['transaction_status' => 'settlement', 'gross_amount' => '50000.00'])]);

        $this->travel(25)->hours();
        Order::batalkanKedaluwarsa();

        $this->assertSame(Order::STATUS_DIPROSES, $order->fresh()->status_pesanan);
    }

    public function test_batal_tetap_berhasil_walau_midtrans_menolak_mematikan_qr(): void
    {
        $order = $this->order();
        $order->payment->update(['midtrans_order_id' => 'BC-TES-0001-1', 'qr_url' => 'https://contoh.test/qr']);
        Http::fake([
            '*/status' => Http::response(['transaction_status' => 'pending']),
            '*/expire' => Http::response(['error' => 'Access denied'], 403),
        ]);

        $this->actingAs($order->user)->post(route('pesanan.cancel', $order));

        $this->assertSame(Order::STATUS_DIBATALKAN, $order->fresh()->status_pesanan);
    }

    public function test_pesanan_yang_sudah_dibayar_tidak_bisa_dibatalkan(): void
    {
        $order = $this->order();
        $order->payment->update(['midtrans_order_id' => 'BC-TES-0001-1', 'qr_url' => 'https://contoh.test/qr']);
        Http::fake(['*/status' => Http::response([
            'transaction_status' => 'settlement', 'gross_amount' => '50000.00',
        ])]);

        $this->actingAs($order->user)->post(route('pesanan.cancel', $order))->assertSessionHas('error');

        $this->assertSame(Order::STATUS_DIPROSES, $order->fresh()->status_pesanan);
    }
}
