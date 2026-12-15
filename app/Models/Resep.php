<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model Resep (takaran bahan baku untuk satu menu), sesuai class diagram SRS 4.5.2.4.
 * Satu baris = satu bahan dalam resep satu menu.
 */
#[Fillable(['id_menu', 'id_bahan_baku', 'jumlah_bahan'])]
class Resep extends Model
{
    protected $table = 'resep';

    protected $primaryKey = 'id_resep';

    protected function casts(): array
    {
        return [
            'jumlah_bahan' => 'decimal:2',
        ];
    }

    // Relasi "memiliki": baris resep milik satu menu
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'id_menu', 'id_menu');
    }

    // Relasi "menggunakan": baris resep memakai satu bahan baku
    public function bahanBaku(): BelongsTo
    {
        return $this->belongsTo(BahanBaku::class, 'id_bahan_baku', 'id_bahan_baku');
    }

    public function simpan(): bool
    {
        return $this->save();
    }

    public function ubah(): bool
    {
        return $this->save();
    }

    public function hapus(): bool
    {
        return (bool) $this->delete();
    }

    /**
     * Seluruh baris resep satu menu beserta bahan bakunya, urut sesuai urutan input.
     */
    public static function getByMenu(int|string $idMenu): Collection
    {
        return static::with('bahanBaku')->where('id_menu', $idMenu)->orderBy('id_resep')->get();
    }

    /**
     * Baris resep yang memakai bahan baku ini, beserta menunya
     * (dipakai sebelum bahan baku dihapus).
     */
    public static function getByBahan(int|string $idBahan): Collection
    {
        return static::with('menu')->where('id_bahan_baku', $idBahan)->get();
    }
}
