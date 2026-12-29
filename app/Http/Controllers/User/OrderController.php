<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Midtrans;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    /**
     * Tampilkan QRIS Midtrans untuk pesanan yang belum dibayar.
     */
    public function pembayaran(Order $order, Midtrans $midtrans)
    {
        if ($order->user_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk pesanan ini.');
        }

        $order->load('payment');
        $qrisError = null;
        $simulasi = $midtrans->simulation();

        if ($order->status_pesanan === Order::STATUS_MENUNGGU_PEMBAYARAN && $order->payment && !$simulasi) {
            if (!$midtrans->configured()) {
                $qrisError = 'Pembayaran QRIS belum diaktifkan oleh toko. Silakan hubungi admin.';
            } else {
                try {
                    // Cek dulu: bisa jadi sudah dibayar, atau QR lama sudah kedaluwarsa
                    $midtrans->sync($order);
                    $order->refresh()->load('payment');

                    if ($order->status_pesanan === Order::STATUS_MENUNGGU_PEMBAYARAN && !$order->payment->qr_url) {
                        $midtrans->createQris($order);
                    }
                } catch (\Exception $e) {
                    report($e);
                    $qrisError = 'Kode QRIS belum bisa dibuat. Coba muat ulang halaman ini sebentar lagi.';
                }
            }
        }

        $order->load(['payment', 'items.variant', 'items.product']);

        return view('User.pesanan.pembayaran', compact('order', 'qrisError', 'simulasi'));
    }

    /**
     * Tombol "sudah bayar" untuk mode percobaan (belum ada Server Key).
     */
    public function simulasiBayar(Order $order, Midtrans $midtrans)
    {
        abort_unless($midtrans->simulation(), 404);
        abort_unless($order->user_id === Auth::id(), 403);

        if ($order->status_pesanan !== Order::STATUS_MENUNGGU_PEMBAYARAN) {
            return back()->with('error', 'Pesanan ini tidak sedang menunggu pembayaran.');
        }

        $order->markPaid('Simulasi pembayaran (mode percobaan, tidak ada uang yang dibayarkan).');

        return redirect()->route('pesanan.pembayaran', $order)->with('success', 'Simulasi pembayaran berhasil.');
    }

    /**
     * Dipanggil berkala oleh halaman pembayaran.
     */
    public function statusPembayaran(Order $order, Midtrans $midtrans)
    {
        abort_unless($order->user_id === Auth::id(), 403);

        try {
            $midtrans->sync($order->load('payment'));
        } catch (\Exception $e) {
            report($e);
        }

        $order->refresh()->load('payment');

        return response()->json([
            // halaman dimuat ulang bila status berubah atau QR kedaluwarsa
            'berubah' => $order->status_pesanan !== Order::STATUS_MENUNGGU_PEMBAYARAN || !$order->payment?->qr_url,
        ]);
    }

    /**
     * Tampilkan detail pesanan pelanggan (FRI-04, FRI-05, dan FRI-06).
     */
    public function show(Order $order)
    {
        if ($order->user_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk pesanan ini.');
        }

        $order->load(['payment', 'items.variant', 'items.product', 'histories.changer']);

        return view('User.pesanan.show', compact('order'));
    }

    /**
     * Tampilkan nota siap cetak untuk pemilik pesanan.
     */
    public function nota(Order $order)
    {
        if ($order->user_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk pesanan ini.');
        }

        $order->load(['user', 'payment', 'items.variant', 'items.product']);

        return view('Shared.nota-pesanan', [
            'order'   => $order,
            'backUrl' => route('pesanan.show', $order),
            'isAdmin' => false,
        ]);
    }

    /**
     * Tampilkan halaman pelacakan pesanan pelanggan dengan status stepper dan timeline riwayat (FRI-05).
     */
    public function lacak(Order $order)
    {
        if ($order->user_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk pesanan ini.');
        }

        $order->load(['payment', 'items.variant', 'items.product', 'histories.changer']);

        return view('User.pesanan.lacak', compact('order'));
    }

    /**
     * Konfirmasi pesanan diterima oleh pelanggan saat status sedang 'dikirim' (FRI-05).
     */
    public function terima(Order $order)
    {
        if ($order->user_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk pesanan ini.');
        }

        if ($order->status_pesanan !== Order::STATUS_DIKIRIM) {
            return back()->with('error', 'Pesanan hanya dapat dikonfirmasi diterima saat dalam status dikirim.');
        }

        try {
            $order->changeStatus(
                Order::STATUS_SELESAI,
                'Pesanan telah diterima oleh pelanggan.',
                Auth::id()
            );
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Terima kasih! Pesanan Anda telah selesai.');
    }

    /**
     * Batalkan pesanan oleh pelanggan selama masih menunggu pembayaran, kembalikan stok ke toko (FRI-04 dan FRI-05).
     */
    public function cancel(Order $order)
    {
        if ($order->user_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk pesanan ini.');
        }

        if ($order->status_pesanan !== Order::STATUS_MENUNGGU_PEMBAYARAN) {
            return back()->with('error', 'Pesanan ini tidak dapat dibatalkan karena sudah diproses atau status tidak sesuai.');
        }

        try {
            if (!app(Midtrans::class)->closePending($order)) {
                return back()->with('error', 'Pesanan ini sudah dibayar sehingga tidak dapat dibatalkan.');
            }

            $order->changeStatus(
                Order::STATUS_DIBATALKAN,
                'Pesanan dibatalkan oleh pelanggan.',
                Auth::id()
            );
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pesanan berhasil dibatalkan dan stok produk telah dikembalikan ke toko.');
    }
}
