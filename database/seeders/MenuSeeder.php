<?php

namespace Database\Seeders;

use App\Models\KategoriMenu;
use App\Models\Menu;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    /**
     * Menu awal sesuai PRD 3.11, tanpa gambar (tampilan memakai placeholder).
     */
    public function run(): void
    {
        $daftarMenu = [
            'Kopi' => [
                'Americano' => 15000,
                'Aren Latte' => 19000,
                'Vanilla Latte' => 19000,
                'Pinky Latte' => 19000,
                // Bomberry memakai Biji Kopi (resep dari pemilik), jadi masuk kategori Kopi
                'Bomberry' => 20000,
            ],
            'Non-Kopi' => [
                'Matcha Latte' => 20000,
                'Red Velvet' => 18000,
                'Sp Pure' => 22000,
            ],
        ];

        foreach ($daftarMenu as $namaKategori => $menuKategori) {
            $kategori = KategoriMenu::where('nama_kategori', $namaKategori)->firstOrFail();

            foreach ($menuKategori as $namaMenu => $harga) {
                Menu::updateOrCreate(
                    ['nama_menu' => $namaMenu],
                    [
                        'id_kategori' => $kategori->id_kategori,
                        'harga' => $harga,
                        'gambar' => null,
                        'status' => 'Aktif',
                    ],
                );
            }
        }
    }
}
