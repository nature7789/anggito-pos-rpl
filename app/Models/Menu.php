<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['id_kategori', 'nama_menu', 'harga', 'gambar', 'status'])]
class Menu extends Model
{
    protected $table = 'menu';

    protected $primaryKey = 'id_menu';

    protected function casts(): array
    {
        return [
            'harga' => 'integer',
        ];
    }

    // Relasi "mengelompokkan": menu milik satu kategori
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriMenu::class, 'id_kategori', 'id_kategori');
    }

    // Relasi "tercatat dalam": menu tercatat di banyak detail transaksi
    public function detailTransaksi(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class, 'id_menu', 'id_menu');
    }
}
