<?php

namespace Database\Seeders;

use App\Models\KategoriMenu;
use Illuminate\Database\Seeder;

class KategoriMenuSeeder extends Seeder
{
    /**
     * Kategori menu sesuai SRS 6.1 c.2 (Kopi/Non-Kopi).
     */
    public function run(): void
    {
        foreach (['Kopi', 'Non-Kopi'] as $namaKategori) {
            KategoriMenu::updateOrCreate(['nama_kategori' => $namaKategori]);
        }
    }
}
