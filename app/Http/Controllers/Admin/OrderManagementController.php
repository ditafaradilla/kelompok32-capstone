<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Midtrans;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        // Jika status yang dipilih adalah 'dikirim', wajib mengisi kurir dan nomor resi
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
            // Pesanan lama yang masih "menunggu verifikasi": tandai lunas sekaligus catat pemasukan
            if ($order->status_pesanan === Order::STATUS_MENUNGGU_VERIFIKASI && $validated['status'] === Order::STATUS_DIPROSES) {
                $order->markPaid($validated['catatan'] ?? 'Pembayaran dikonfirmasi admin.', Auth::id());

                return back()->with('success', "Pesanan #{$order->nomor_pesanan} sekarang dikemas.");
            }

            if ($validated['status'] === Order::STATUS_DIBATALKAN && !app(Midtrans::class)->closePending($order)) {
                return back()->with('error', 'Pesanan ini ternyata sudah dibayar. Muat ulang halaman.');
            }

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
