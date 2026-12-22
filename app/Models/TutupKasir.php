<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model TutupKasir, sesuai class diagram SRS 4.5.2.5.
 * selisih = uang_fisik − total_kas (boleh negatif).
 */
#[Fillable(['id_user', 'tanggal', 'total_kas', 'uang_fisik', 'selisih', 'keterangan'])]
class TutupKasir extends Model
{
    protected $table = 'tutup_kasir';

    protected $primaryKey = 'id_tutup_kasir';

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'total_kas' => 'integer',
            'uang_fisik' => 'integer',
            'selisih' => 'integer',
        ];
    }

    // Relasi: tutup kasir dilakukan oleh satu pengguna (admin)
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function simpan(): bool
    {
        return $this->save();
    }

    /**
     * Data tutup kasir pada tanggal tertentu (format Y-m-d), atau null jika belum ada.
     * Satu tanggal hanya punya satu tutup kasir (keputusan C1).
     */
    public static function getByTanggal(string $tanggal): ?TutupKasir
    {
        // whereDate: cast 'date' menyimpan "Y-m-d 00:00:00"; MySQL memotongnya, SQLite (test) tidak
        return static::whereDate('tanggal', $tanggal)->first();
    }

    /**
     * True jika selisih lebih dari 10% total kas (SRS 5.1.3 f). Dihitung dari data tersimpan,
     * karena tabel tidak punya kolom anomali (keputusan C2). Dibandingkan tanpa pembagian:
     * |selisih| × 10 > total_kas, sehingga total kas 0 dengan selisih ≠ 0 termasuk anomali (C3).
     */
    public function isAnomali(): bool
    {
        return abs($this->selisih) * 10 > $this->total_kas;
    }
}
