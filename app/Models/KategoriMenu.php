<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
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
}
