<?php

namespace App\Models;

use App\Services\Midtrans;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Order extends Model
{
    use HasFactory;

    /** Lama waktu bayar sebelum pesanan batal otomatis. */
    public const BATAS_BAYAR_JAM = 24;

    // Status Pesanan Konstanta
    public const STATUS_MENUNGGU_PEMBAYARAN = 'menunggu_pembayaran';
    public const STATUS_MENUNGGU_VERIFIKASI = 'menunggu_verifikasi';
    public const STATUS_DIPROSES             = 'diproses';
    public const STATUS_DIKIRIM              = 'dikirim';
    public const STATUS_SELESAI              = 'selesai';
    public const STATUS_DIBATALKAN           = 'dibatalkan';

    public const STATUS_LABELS = [
        self::STATUS_MENUNGGU_PEMBAYARAN => 'Menunggu Pembayaran',
        self::STATUS_MENUNGGU_VERIFIKASI => 'Menunggu Verifikasi',
        self::STATUS_DIPROSES             => 'Dikemas',
        self::STATUS_DIKIRIM              => 'Dikirim',
        self::STATUS_SELESAI              => 'Selesai',
        self::STATUS_DIBATALKAN           => 'Dibatalkan',
    ];

    public const PERLU_DITANGANI_STATUSES = [
        self::STATUS_MENUNGGU_VERIFIKASI,
        self::STATUS_DIPROSES,
    ];

    public const ACTIVE_STATUSES = [
        self::STATUS_MENUNGGU_PEMBAYARAN,
        self::STATUS_MENUNGGU_VERIFIKASI,
        self::STATUS_DIPROSES,
        self::STATUS_DIKIRIM,
    ];

    /**
     * Aturan transisi status yang sah (State Machine FRI-05).
     */
    public const ALLOWED_TRANSITIONS = [
        self::STATUS_MENUNGGU_PEMBAYARAN => [
            self::STATUS_MENUNGGU_VERIFIKASI,
            self::STATUS_DIBATALKAN,
        ],
        self::STATUS_MENUNGGU_VERIFIKASI => [
            self::STATUS_DIPROSES,
            self::STATUS_MENUNGGU_PEMBAYARAN,
            self::STATUS_DIBATALKAN,
        ],
        self::STATUS_DIPROSES => [
            self::STATUS_DIKIRIM,
            self::STATUS_DIBATALKAN,
        ],
        self::STATUS_DIKIRIM => [
            self::STATUS_SELESAI,
        ],
        self::STATUS_SELESAI => [],
        self::STATUS_DIBATALKAN => [],
    ];

    protected $fillable = [
        'user_id',
        'nomor_pesanan',
        'tanggal_pesanan',
        'total_harga',
        'alamat_pengiriman',
        'nama_penerima',
        'telepon_penerima',
        'catatan',
        'ongkir',
        'status_pesanan',
        'kurir',
        'nomor_resi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pesanan' => 'datetime',
            'total_harga'     => 'integer',
            'ongkir'          => 'integer',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payment()
    {
        return $this->hasOne(Payment::class);
    }

    public function histories()
    {
        return $this->hasMany(OrderStatusHistory::class)->oldest();
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status_pesanan] ?? $this->status_pesanan;
    }

    public function canBeCancelled(): bool
    {
        return $this->status_pesanan === self::STATUS_MENUNGGU_PEMBAYARAN;
    }

    public function isPerluDitangani(): bool
    {
        return in_array($this->status_pesanan, self::PERLU_DITANGANI_STATUSES, true);
    }

    /**
     * Satu sumber kebenaran untuk pesanan yang perlu ditangani admin
     * (menunggu verifikasi bukti bayar atau sedang diproses).
     */
    public function scopePerluDitangani($query)
    {
        return $query->whereIn('status_pesanan', self::PERLU_DITANGANI_STATUSES);
    }

    /**
     * Pesanan aktif pelanggan (belum selesai dan belum dibatalkan).
     */
    public function scopeAktifPelanggan($query)
    {
        return $query->whereIn('status_pesanan', self::ACTIVE_STATUSES);
    }

    /**
     * Urutkan pesanan prioritas admin: perlu tindakan di atas, lalu terbaru.
     */
    public function scopeUrutanPrioritasAdmin($query)
    {
        return $query->orderByRaw(
            "CASE
                WHEN status_pesanan = ? THEN 0
                WHEN status_pesanan = ? THEN 1
                ELSE 2
            END ASC",
            [self::STATUS_MENUNGGU_VERIFIKASI, self::STATUS_DIPROSES]
        )->latest('tanggal_pesanan')->latest('id');
    }

    /**
     * Dapatkan daftar status berikutnya yang sah dari status saat ini.
     */
    public function getNextAllowedStatuses(): array
    {
        return self::ALLOWED_TRANSITIONS[$this->status_pesanan] ?? [];
    }

    /**
     * Catat riwayat awal saat pesanan pertama kali dibuat.
     */
    public function recordInitialHistory(?string $catatan = null, ?int $userId = null): OrderStatusHistory
    {
        return $this->histories()->create([
            'status'     => $this->status_pesanan,
            'catatan'    => $catatan ?? 'Pesanan berhasil dibuat, menunggu pembayaran pelanggan.',
            'changed_by' => $userId ?? Auth::id() ?? $this->user_id,
        ]);
    }

    /**
     * Kembalikan stok item pesanan ke lokasi bertipe toko.
     */
    public function restoreStock(): void
    {
        $this->loadMissing('items');

        foreach ($this->items as $item) {
            $stockRecord = ProductStock::where('product_variant_id', $item->product_variant_id)
                ->whereHas('location', fn($q) => $q->where('type', 'toko'))
                ->orderByDesc('quantity')
                ->lockForUpdate()
                ->first();

            if ($stockRecord) {
                $stockRecord->quantity += $item->jumlah;
                $stockRecord->save();
            } else {
                $storeLocation = Location::where('type', 'toko')->first();
                if ($storeLocation) {
                    ProductStock::create([
                        'product_variant_id' => $item->product_variant_id,
                        'location_id'        => $storeLocation->id,
                        'quantity'           => $item->jumlah,
                    ]);
                }
            }
        }
    }

    /**
     * Ubah status pesanan secara terpusat dengan validasi transisi,
     * pengembalian stok jika dibatalkan, dan pencatatan riwayat (FRI-05).
     */
    public function changeStatus(
        string $status,
        ?string $catatan = null,
        ?int $userId = null,
        ?string $kurir = null,
        ?string $nomorResi = null
    ): void {
        $allowed = self::ALLOWED_TRANSITIONS[$this->status_pesanan] ?? [];
        if (!in_array($status, $allowed, true)) {
            $currentLabel = $this->status_label;
            $targetLabel = self::STATUS_LABELS[$status] ?? $status;
            throw new \DomainException("Perubahan status dari '{$currentLabel}' ke '{$targetLabel}' tidak diizinkan.");
        }

        $userId = $userId ?? Auth::id();

        DB::transaction(function () use ($status, $catatan, $userId, $kurir, $nomorResi) {
            if ($status === self::STATUS_DIBATALKAN) {
                $this->restoreStock();

                if ($this->payment) {
                    $this->payment->status_pembayaran = Payment::STATUS_DITOLAK;
                    $this->payment->save();
                }
            }

            if ($kurir !== null) {
                $this->kurir = $kurir;
            }
            if ($nomorResi !== null) {
                $this->nomor_resi = $nomorResi;
            }

            $this->status_pesanan = $status;
            $this->save();

            $this->histories()->create([
                'status'     => $status,
                'catatan'    => $catatan,
                'changed_by' => $userId,
            ]);
        });
    }

    public function batasBayar(): Carbon
    {
        return $this->tanggal_pesanan->copy()->addHours(self::BATAS_BAYAR_JAM);
    }

    /**
     * Batalkan pesanan yang belum dibayar sampai lewat batas waktu (stok dikembalikan).
     */
    public static function batalkanKedaluwarsa(): void
    {
        $expired = self::where('status_pesanan', self::STATUS_MENUNGGU_PEMBAYARAN)
            ->where('tanggal_pesanan', '<=', now()->subHours(self::BATAS_BAYAR_JAM))
            ->limit(20)
            ->get();

        foreach ($expired as $order) {
            try {
                // Cek ke Midtrans dulu: kalau ternyata sudah dibayar, jangan dibatalkan
                if (!app(Midtrans::class)->closePending($order)) {
                    continue;
                }

                DB::transaction(function () use ($order) {
                    $locked = self::lockForUpdate()->findOrFail($order->id);

                    if ($locked->status_pesanan !== self::STATUS_MENUNGGU_PEMBAYARAN) {
                        return;
                    }

                    $locked->changeStatus(
                        self::STATUS_DIBATALKAN,
                        'Dibatalkan otomatis: tidak dibayar dalam ' . self::BATAS_BAYAR_JAM . ' jam.'
                    );
                    // Dibatalkan sistem, bukan oleh pengguna yang sedang membuka halaman
                    $locked->histories()->reorder()->latest('id')->first()->update(['changed_by' => null]);
                });
            } catch (\Exception $e) {
                report($e); // dicoba lagi pada pengecekan berikutnya
            }
        }
    }

    /**
     * Tandai pesanan lunas: status langsung "Dikemas" dan pemasukan dicatat.
     * Aman dipanggil berkali-kali (webhook dan cek status bisa datang bersamaan).
     */
    public function markPaid(string $catatan, ?int $userId = null): void
    {
        DB::transaction(function () use ($catatan, $userId) {
            $order = self::lockForUpdate()->findOrFail($this->id);
            $payment = $order->payment;

            if (!$payment || $payment->status_pembayaran === Payment::STATUS_LUNAS) {
                return;
            }

            $payment->status_pembayaran = Payment::STATUS_LUNAS;
            $payment->tanggal_bayar = now();
            $payment->qr_url = null;

            // Uang masuk untuk pesanan yang sudah batal: jangan dikirim, tandai untuk refund
            if ($order->status_pesanan === self::STATUS_DIBATALKAN) {
                $payment->catatan_admin = 'Dibayar setelah pesanan dibatalkan. Perlu refund lewat dashboard Midtrans.';
                $payment->save();
                Log::warning("Pesanan batal {$order->nomor_pesanan} menerima pembayaran, perlu refund.");

                return;
            }

            $payment->save();
            $order->status_pesanan = self::STATUS_DIPROSES;
            $order->save();
            $order->histories()->create(['status' => self::STATUS_DIPROSES, 'catatan' => $catatan, 'changed_by' => $userId]);

            Transaction::firstOrCreate(['reference' => $order->nomor_pesanan], [
                'transaction_date' => date('Y-m-d'),
                'type'             => Transaction::TYPE_INCOME,
                'category'         => 'Penjualan Online',
                'amount'           => $order->total_harga,
                'payment_status'   => Transaction::STATUS_PAID,
                'payment_method'   => $payment->metode_pembayaran === Payment::METODE_QRIS ? 'QRIS' : 'Transfer Bank',
                'description'      => "Penjualan online pesanan #{$order->nomor_pesanan} ({$order->nama_penerima})\n"
                    . $order->items->map(fn ($item) => sprintf(
                        '- %d x %s @Rp%s = Rp%s',
                        $item->jumlah,
                        $item->nama_produk,
                        number_format($item->harga_satuan, 0, ',', '.'),
                        number_format($item->jumlah * $item->harga_satuan, 0, ',', '.')
                    ))->implode("\n"),
                'created_by'       => $userId,
            ]);
        });

        $this->refresh();
    }

    /**
     * Buat nomor pesanan unik berformat BC-YYYYMMDD-XXXX secara urut harian.
     */
    public static function generateNomorPesanan(): string
    {
        $datePart = date('Ymd');
        $prefix = "BC-{$datePart}-";
        $todayCount = self::whereDate('tanggal_pesanan', date('Y-m-d'))->count();
        $nextSeq = $todayCount + 1;

        do {
            $nomor = $prefix . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);
            $nextSeq++;
        } while (self::where('nomor_pesanan', $nomor)->exists());

        return $nomor;
    }
}
