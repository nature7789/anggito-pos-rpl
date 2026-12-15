<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    // Relasi "tercatat dalam": detail transaksi merujuk ke satu menu
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'id_menu', 'id_menu');
    }

    /**
     * True jika menu pernah tercatat di transaksi (dipakai sebelum menu dihapus).
     */
    public static function cekMenuDipakai(int|string $idMenu): bool
    {
        return static::where('id_menu', $idMenu)->exists();
    }
}
