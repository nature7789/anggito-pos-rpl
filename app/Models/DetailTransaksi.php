<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model DetailTransaksi, sesuai class diagram SRS 4.5.2.2 dan 4.5.2.3.
 */
#[Fillable(['id_transaksi', 'id_menu', 'jumlah', 'harga', 'subtotal', 'catatan'])]
class DetailTransaksi extends Model
{
    protected $table = 'detail_transaksi';

    protected $primaryKey = 'id_detail';

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'harga' => 'integer',
            'subtotal' => 'integer',
        ];
    }

    // Relasi "memiliki": detail milik satu transaksi
    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'id_transaksi', 'id_transaksi');
    }

    // Relasi "tercatat dalam": detail transaksi merujuk ke satu menu
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'id_menu', 'id_menu');
    }

    /**
     * Mengisi subtotal (harga × jumlah) lalu menyimpan baris detail.
     */
    public function simpan(): bool
    {
        $this->subtotal = $this->hitungSubtotal();

        return $this->save();
    }

    /**
     * Subtotal = harga satuan saat transaksi × jumlah (SRS 6.1 b.6).
     */
    public function hitungSubtotal(): int
    {
        return (int) $this->harga * (int) $this->jumlah;
    }

    /**
     * True jika menu pernah tercatat di transaksi (dipakai sebelum menu dihapus).
     */
    public static function cekMenuDipakai(int|string $idMenu): bool
    {
        return static::where('id_menu', $idMenu)->exists();
    }
}
