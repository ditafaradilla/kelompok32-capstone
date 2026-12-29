<?php

namespace App\Models;

use App\Services\SizeRecommender;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Baby extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'nama_bayi',
        'tanggal_lahir',
        'jenis_kelamin',
        'berat_badan',
        'tinggi_badan',
        'pengingat_ditunda_sampai',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir'            => 'date',
            'berat_badan'              => 'decimal:2',
            'tinggi_badan'             => 'decimal:1',
            'pengingat_ditunda_sampai' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Accessor usia_bulan: selisih bulan dari tanggal_lahir sampai hari ini, minimal 0.
     */
    public function getUsiaBulanAttribute(): int
    {
        if (!$this->tanggal_lahir) {
            return 0;
        }

        $birthDate = Carbon::parse($this->tanggal_lahir);
        $now = Carbon::now();

        if ($birthDate->greaterThan($now)) {
            return 0;
        }

        return (int) max(0, $birthDate->diffInMonths($now));
    }

    /**
     * Satu sumber kebenaran: daftar alasan mengapa data bayi perlu diperbarui.
     * Mengembalikan array kosong jika tidak ada pengingat atau sedang ditunda.
     *
     * @return array<int, array<string, mixed>>
     */
    public function perluDiperbarui(): array
    {
        if ($this->pengingat_ditunda_sampai && $this->pengingat_ditunda_sampai->isFuture()) {
            return [];
        }

        $reasons = [];
        $referenceTime = $this->updated_at ?? $this->created_at;

        // Alasan A: data terakhir diperbarui lebih dari N hari lalu (default 30 hari)
        $reminderDays = (int) config('baby.reminder_days', 30);
        if ($referenceTime) {
            $daysSinceUpdate = (int) $referenceTime->diffInDays(Carbon::now());
            if ($daysSinceUpdate > $reminderDays) {
                $reasons[] = [
                    'kode'  => 'usia_data',
                    'hari'  => $daysSinceUpdate,
                    'pesan' => "Data {$this->nama_bayi} terakhir diperbarui {$daysSinceUpdate} hari lalu",
                ];
            }
        }

        // Alasan B: usia saat ini sudah masuk ukuran berikutnya dibanding saat data terakhir disimpan
        if ($this->tanggal_lahir && $referenceTime) {
            $birthDate = Carbon::parse($this->tanggal_lahir);
            $usiaSaatDisimpan = $birthDate->greaterThan($referenceTime)
                ? 0
                : (int) max(0, $birthDate->diffInMonths($referenceTime));
            $usiaSaatIni = $this->usia_bulan;

            if ($usiaSaatIni > $usiaSaatDisimpan) {
                $recommender = app(SizeRecommender::class);

                // Bandingkan berdasarkan usia saja. Berat/tinggi yang tersimpan sama untuk
                // kedua perhitungan, jadi tidak boleh menutupi perubahan ukuran karena usia.
                $recLama = $recommender->recommendFromMeasurements($usiaSaatDisimpan, null, null);
                $recBaru = $recommender->recommendFromMeasurements($usiaSaatIni, null, null);

                $ukuranLama = $recLama['ukuran_utama'] ?? null;
                $ukuranBaru = $recBaru['ukuran_utama'] ?? null;

                if ($ukuranLama && $ukuranBaru && $ukuranLama !== $ukuranBaru) {
                    $reasons[] = [
                        'kode'   => 'ukuran_berubah',
                        'ukuran' => $ukuranBaru,
                        'pesan'  => "{$this->nama_bayi} sudah masuk usia ukuran {$ukuranBaru}; perbarui berat dan tinggi agar rekomendasi tetap akurat",
                    ];
                }
            }
        }

        return $reasons;
    }

    public function adaPengingat(): bool
    {
        return count($this->perluDiperbarui()) > 0;
    }

    public function pesanPengingat(): ?string
    {
        $reasons = $this->perluDiperbarui();

        return $reasons[0]['pesan'] ?? null;
    }
}

