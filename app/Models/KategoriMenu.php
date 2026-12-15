<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama_kategori'])]
class KategoriMenu extends Model
{
    protected $table = 'kategori_menu';

    protected $primaryKey = 'id_kategori';

    // Relasi "mengelompokkan": satu kategori memiliki banyak menu
    public function menu(): HasMany
    {
        return $this->hasMany(Menu::class, 'id_kategori', 'id_kategori');
    }

    /**
     * Semua kategori untuk pilihan di form menu (Kopi, Non-Kopi).
     */
    public static function getAll(): Collection
    {
        return static::orderBy('id_kategori')->get();
    }
}
