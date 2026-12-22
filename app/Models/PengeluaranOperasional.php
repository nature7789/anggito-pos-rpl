<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model PengeluaranOperasional, sesuai class diagram SRS 4.5.2.5.
 * Kolom jumlah = "Nominal" di form (atribut inputNominal PengeluaranView).
 * getByPeriode(periode) dan getTotal(periode) dibuat di S3-03.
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
}
