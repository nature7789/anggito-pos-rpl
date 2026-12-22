<?php

namespace App\Models;

use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Transaksi, sesuai class diagram SRS 4.5.2.2.
 * Uang diterima dan kembalian tidak disimpan (keputusan Q2): keduanya atribut PembayaranView.
 */
#[Fillable(['id_user', 'tanggal', 'total', 'metode_pembayaran'])]
class Transaksi extends Model
{
    protected $table = 'transaksi';

    protected $primaryKey = 'id_transaksi';

    protected function casts(): array
    {
        return [
            'tanggal' => 'datetime',
            'total' => 'integer',
        ];
    }

    // Relasi "melakukan": transaksi dicatat oleh satu pengguna (kasir/admin)
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    // Relasi "memiliki": satu transaksi memiliki banyak detail
    public function detailTransaksi(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class, 'id_transaksi', 'id_transaksi');
    }

    public function simpan(): bool
    {
        return $this->save();
    }

    /**
     * Mencari transaksi berdasarkan id. Id yang tidak ada menghasilkan halaman 404.
     */
    public static function cariById(int|string $id): Transaksi
    {
        return static::findOrFail($id);
    }

    /**
     * Total transaksi Tunai pada satu tanggal (format Y-m-d) = uang tunai yang seharusnya
     * ada di laci (SCP-005 a). Transaksi QRIS tidak dihitung.
     */
    public static function getTotalTunai(string $tanggal): int
    {
        return (int) static::where('metode_pembayaran', 'Tunai')
            ->whereDate('tanggal', $tanggal)
            ->sum('total');
    }

    /**
     * Transaksi dalam satu periode (tanggal awal s.d. akhir, termasuk kedua ujung),
     * urut menurut waktu. Dipakai untuk omzet dan jumlah transaksi (SCP-005 d–e).
     */
    public static function getByPeriode(CarbonPeriod $periode): Collection
    {
        return static::whereDate('tanggal', '>=', $periode->getStartDate()->toDateString())
            ->whereDate('tanggal', '<=', $periode->getEndDate()->toDateString())
            ->orderBy('tanggal')
            ->orderBy('id_transaksi')
            ->get();
    }

    /**
     * Detail transaksi beserta menunya, urut sesuai urutan input.
     */
    public function getDetail(): Collection
    {
        return $this->detailTransaksi()->with('menu')->orderBy('id_detail')->get();
    }
}
