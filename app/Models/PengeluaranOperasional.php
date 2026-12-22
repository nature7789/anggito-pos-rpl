<?php

namespace App\Models;

use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model PengeluaranOperasional, sesuai class diagram SRS 4.5.2.5.
 * Kolom jumlah = "Nominal" di form (atribut inputNominal PengeluaranView).
 * Parameter periode = CarbonPeriod (tanggal awal s.d. akhir), dibuat LaporanController.
 */
#[Fillable(['id_user', 'kategori', 'tanggal', 'jumlah', 'keterangan'])]
class PengeluaranOperasional extends Model
{
    /**
     * Pilihan kategori (SRS 6.1 e.3), sama dengan enum kolom kategori.
     */
    public const KATEGORI = ['Es Batu', 'Listrik', 'Gas', 'Kemasan', 'Lain-lain'];

    protected $table = 'pengeluaran_operasional';

    protected $primaryKey = 'id_pengeluaran';

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jumlah' => 'integer',
        ];
    }

    // Relasi: pengeluaran dicatat oleh satu pengguna (admin)
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function simpan(): bool
    {
        return $this->save();
    }

    /**
     * Pengeluaran dalam satu periode (tanggal awal s.d. akhir), urut menurut tanggal,
     * untuk rincian Biaya Operasional di laporan laba rugi.
     */
    public static function getByPeriode(CarbonPeriod $periode): Collection
    {
        return static::dalamPeriode($periode)
            ->orderBy('tanggal')
            ->orderBy('id_pengeluaran')
            ->get();
    }

    /**
     * Total nominal pengeluaran dalam satu periode = Biaya Operasional (SCP-005 e).
     */
    public static function getTotal(CarbonPeriod $periode): int
    {
        return (int) static::dalamPeriode($periode)->sum('jumlah');
    }

    /**
     * whereDate dipakai agar sama di MySQL (kolom date) dan SQLite test (teks tanggal + jam).
     */
    private static function dalamPeriode(CarbonPeriod $periode): Builder
    {
        return static::whereDate('tanggal', '>=', $periode->getStartDate()->toDateString())
            ->whereDate('tanggal', '<=', $periode->getEndDate()->toDateString());
    }
}
