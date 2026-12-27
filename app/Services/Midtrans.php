<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * QRIS lewat Midtrans Core API.
 * https://docs.midtrans.com/reference/qris
 */
class Midtrans
{
    public function configured(): bool
    {
        return filled(config('services.midtrans.server_key'));
    }

    /** Mode percobaan: tanpa Server Key dan hanya di komputer lokal, tidak pernah di server asli. */
    public function simulation(): bool
    {
        return !$this->configured() && app()->environment(['local', 'testing']);
    }

    /** Minta QR baru ke Midtrans dan simpan di data pembayaran. */
    public function createQris(Order $order): void
    {
        // order_id harus unik di Midtrans, termasuk saat QR dibuat ulang
        $midtransOrderId = $order->nomor_pesanan . '-' . now()->format('His') . random_int(100, 999);

        $data = $this->http()->post('/v2/charge', [
            'payment_type'        => 'qris',
            'transaction_details' => ['order_id' => $midtransOrderId, 'gross_amount' => (int) $order->total_harga],
            'qris'                => ['acquirer' => 'gopay'],
            // QR berlaku sampai batas bayar pesanan, bukan 24 jam dari QR dibuat
            'custom_expiry'       => [
                'expiry_duration' => max(1, (int) ceil(now()->diffInMinutes($order->batasBayar()))),
                'unit'            => 'minute',
            ],
        ])->throw()->json();

        // Midtrans bisa membalas HTTP 200 dengan status_code gagal di dalam isi
        $actions = collect($data['actions'] ?? [])->keyBy('name');
        $qrUrl = $actions['generate-qr-code-v2']['url'] ?? $actions['generate-qr-code']['url'] ?? null;

        if (($data['status_code'] ?? null) !== '201' || !$qrUrl) {
            throw new \RuntimeException($data['status_message'] ?? 'Midtrans tidak mengirim kode QR.');
        }

        $order->payment->update([
            'metode_pembayaran' => Payment::METODE_QRIS,
            'status_pembayaran' => Payment::STATUS_BELUM_BAYAR,
            'midtrans_order_id' => $midtransOrderId,
            'qr_url'            => $qrUrl,
        ]);
    }

    /** Tanyakan status terbaru ke Midtrans lalu terapkan ke pesanan. */
    public function sync(Order $order): void
    {
        $payment = $order->payment;

        if (!$this->configured() || !$payment?->midtrans_order_id || $payment->status_pembayaran === Payment::STATUS_LUNAS) {
            return;
        }

        $data = $this->http()->get("/v2/{$payment->midtrans_order_id}/status")->throw()->json();
        $this->apply($payment, $data);
    }

    /** Dipakai hasil cek status maupun notifikasi webhook. */
    public function apply(Payment $payment, array $data): void
    {
        $status = $data['transaction_status'] ?? null;

        if (in_array($status, ['settlement', 'capture'], true)
            && ($data['fraud_status'] ?? 'accept') === 'accept'
            && (int) round((float) ($data['gross_amount'] ?? 0)) === (int) $payment->jumlah_bayar) {
            $payment->order->markPaid('Pembayaran QRIS dikonfirmasi otomatis oleh Midtrans.');
        } elseif (in_array($status, ['expire', 'cancel', 'deny', 'failure'], true)) {
            $payment->update(['qr_url' => null]);
        }
    }

    /**
     * Matikan QR yang masih terbuka sebelum pesanan dibatalkan.
     * Mengembalikan false bila ternyata sudah dibayar.
     */
    public function closePending(Order $order): bool
    {
        $this->sync($order);
        $order->refresh()->load('payment');

        if ($order->payment?->status_pembayaran === Payment::STATUS_LUNAS) {
            return false;
        }

        if ($this->configured() && $order->payment?->qr_url) {
            // Sebisanya saja: sandbox membalas 403 untuk perintah ini. QR tetap mati sendiri di batas bayar,
            // dan pembayaran yang masuk setelah batal ditandai "perlu refund".
            try {
                $this->http()->post("/v2/{$order->payment->midtrans_order_id}/expire");
            } catch (\Exception $e) {
                report($e);
            }
            $order->payment->update(['qr_url' => null]);
        }

        return true;
    }

    public function validSignature(array $data): bool
    {
        $expected = hash('sha512', ($data['order_id'] ?? '') . ($data['status_code'] ?? '')
            . ($data['gross_amount'] ?? '') . config('services.midtrans.server_key'));

        return $this->configured() && hash_equals($expected, (string) ($data['signature_key'] ?? ''));
    }

    private function http(): PendingRequest
    {
        $base = config('services.midtrans.is_production')
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';

        return Http::baseUrl($base)
            ->withBasicAuth(config('services.midtrans.server_key'), '')
            ->acceptJson()
            ->timeout(15);
    }
}
