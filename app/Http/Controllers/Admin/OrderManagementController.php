<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderManagementController extends Controller
{
    /**
     * Tampilkan daftar pesanan pelanggan (dengan pencarian dan filter status).
     */
    public function index(Request $request)
    {
        $query = Order::with(['user', 'payment', 'items.variant', 'items.product'])->urutanPrioritasAdmin();

        // Filter status pesanan
        if ($request->filled('status')) {
            $query->where('status_pesanan', $request->status);
        }

        // Pencarian nomor pesanan atau nama penerima
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('nomor_pesanan', 'like', "%{$search}%")
                  ->orWhere('nama_penerima', 'like', "%{$search}%")
                  ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$search}%"));
            });
        }

        $orders = $query->paginate(15)->withQueryString();

        // Hitung statistik untuk badge ringkasan
        $counts = [
            'total'                => Order::count(),
            'menunggu_pembayaran' => Order::where('status_pesanan', Order::STATUS_MENUNGGU_PEMBAYARAN)->count(),
            'menunggu_verifikasi' => Order::where('status_pesanan', Order::STATUS_MENUNGGU_VERIFIKASI)->count(),
            'diproses'             => Order::where('status_pesanan', Order::STATUS_DIPROSES)->count(),
            'dikirim'              => Order::where('status_pesanan', Order::STATUS_DIKIRIM)->count(),
            'selesai'              => Order::where('status_pesanan', Order::STATUS_SELESAI)->count(),
            'dibatalkan'           => Order::where('status_pesanan', Order::STATUS_DIBATALKAN)->count(),
        ];

        return view('Admin.pesanan.index', compact('orders', 'counts'));
    }

    /**
     * Tampilkan detail pesanan pelanggan, bukti pembayaran, data pengiriman, dan riwayat status (FRI-05).
     */
    public function show(Order $order)
    {
        $order->load(['user', 'payment', 'items.variant', 'items.product', 'histories.changer']);

        return view('Admin.pesanan.show', compact('order'));
    }

    /**
     * Endpoint JSON notifikasi real-time pesanan baru/perlu ditangani admin.
     */
    public function notifikasi()
    {
        $count = Order::perluDitangani()->count();
        $latest = Order::perluDitangani()
            ->urutanPrioritasAdmin()
            ->with('user:id,name')
            ->take(5)
            ->get()
            ->map(function (Order $order) {
                $timestamp = $order->tanggal_pesanan ?? $order->created_at;

                return [
                    'id'             => $order->id,
                    'nomor_pesanan'  => $order->nomor_pesanan,
                    'nama_pelanggan' => $order->user?->name ?? $order->nama_penerima,
                    'status'         => $order->status_pesanan,
                    'status_label'   => $order->status_label,
                    'total_harga'    => $order->total_harga,
                    'waktu_relatif'  => $timestamp?->locale('id')->diffForHumans(),
                    'url'            => route('admin.pesanan.show', $order),
                ];
            })
            ->values();

        return response()->json([
            'count'  => $count,
            'latest' => $latest,
        ]);
    }

    /**
     * Tampilkan nota siap cetak untuk admin.
     */
    public function nota(Order $order)
    {
        $order->load(['user', 'payment', 'items.variant', 'items.product']);

        return view('Shared.nota-pesanan', [
            'order'   => $order,
            'backUrl' => route('admin.pesanan.show', $order),
            'isAdmin' => true,
        ]);
    }

    /**
     * Verifikasi bukti pembayaran, ubah status ke diproses, dan catat transaksi pemasukan (idempotent).
     */
    public function verify(Order $order)
    {
        $payment = $order->payment;
        if (!$payment || $payment->status_pembayaran !== Payment::STATUS_MENUNGGU_VERIFIKASI) {
            return back()->with('error', 'Pesanan tidak dalam status menunggu verifikasi pembayaran.');
        }

        DB::transaction(function () use ($order, $payment) {
            // 1. Perbarui status pembayaran & pesanan
            $payment->status_pembayaran = Payment::STATUS_LUNAS;
            $payment->save();

            $order->changeStatus(
                Order::STATUS_DIPROSES,
                'Pembayaran berhasil diverifikasi oleh admin.',
                Auth::id()
            );

            // 2. Catat tepat 1 transaksi pemasukan di tabel transactions (idempotent)
            $exists = Transaction::where('reference', $order->nomor_pesanan)->exists();
            if (!$exists) {
                $method = ($payment->metode_pembayaran === Payment::METODE_QRIS) ? 'QRIS' : 'Transfer Bank';

                Transaction::create([
                    'transaction_date' => date('Y-m-d'),
                    'type'             => Transaction::TYPE_INCOME,
                    'category'         => 'Penjualan Online',
                    'amount'           => $order->total_harga,
                    'payment_status'   => Transaction::STATUS_PAID,
                    'payment_method'   => $method,
                    'reference'        => $order->nomor_pesanan,
                    'description'      => "Penjualan online pesanan #{$order->nomor_pesanan} ({$order->nama_penerima})",
                    'created_by'       => Auth::id(),
                ]);
            }
        });

        return back()->with('success', "Pesanan #{$order->nomor_pesanan} berhasil diverifikasi dan diproses. Pemasukan telah dicatat di pembukuan.");
    }

    /**
     * Tolak bukti pembayaran dengan catatan admin, kembalikan status ke menunggu pembayaran.
     */
    public function reject(Request $request, Order $order)
    {
        $request->validate([
            'catatan_admin' => 'required|string|max:500',
        ], [
            'catatan_admin.required' => 'Alasan / catatan penolakan bukti pembayaran wajib diisi.',
            'catatan_admin.max'      => 'Catatan admin maksimal 500 karakter.',
        ]);

        $payment = $order->payment;
        if (!$payment) {
            return back()->with('error', 'Informasi pembayaran tidak ditemukan.');
        }

        $payment->status_pembayaran = Payment::STATUS_DITOLAK;
        $payment->catatan_admin = $request->catatan_admin;
        $payment->save();

        $order->changeStatus(
            Order::STATUS_MENUNGGU_PEMBAYARAN,
            'Bukti pembayaran ditolak admin: ' . $request->catatan_admin,
            Auth::id()
        );

        return back()->with('success', "Bukti pembayaran pesanan #{$order->nomor_pesanan} ditolak. Pesanan dikembalikan ke status menunggu pembayaran.");
    }

    /**
     * Perbarui status pesanan secara manual oleh admin sesuai transisi yang sah (FRI-05).
     */
    public function updateStatus(Request $request, Order $order)
    {
        $allowedStatuses = $order->getNextAllowedStatuses();

        if (empty($allowedStatuses)) {
            return back()->with('error', 'Pesanan ini sudah mencapai status akhir dan tidak dapat diubah lagi.');
        }

        $rules = [
            'status'  => ['required', 'string', Rule::in($allowedStatuses)],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];

        // Jika status yang dipilih adalah 'dikirim', wajib mengisi kurir & nomor resi
        if ($request->status === Order::STATUS_DIKIRIM) {
            $rules['kurir']      = ['required', 'string', 'max:100'];
            $rules['nomor_resi'] = ['required', 'string', 'max:100'];
        }

        $messages = [
            'status.required'     => 'Status baru wajib dipilih.',
            'status.in'           => 'Status yang dipilih tidak sah untuk transisi pesanan saat ini.',
            'kurir.required'      => 'Nama kurir / ekspedisi wajib diisi saat pesanan dikirim.',
            'nomor_resi.required' => 'Nomor resi pengiriman wajib diisi saat pesanan dikirim.',
            'catatan.max'         => 'Catatan maksimal 500 karakter.',
        ];

        $validated = $request->validate($rules, $messages);

        try {
            $order->changeStatus(
                $validated['status'],
                $validated['catatan'] ?? null,
                Auth::id(),
                $validated['kurir'] ?? null,
                $validated['nomor_resi'] ?? null
            );
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal memperbarui status pesanan: ' . $e->getMessage());
        }

        return back()->with('success', "Status pesanan #{$order->nomor_pesanan} berhasil diperbarui menjadi '{$order->status_label}'.");
    }
}
