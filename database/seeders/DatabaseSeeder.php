<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Urutan penting: menu membutuhkan kategori; resep membutuhkan menu dan bahan baku
        $this->call([
            UserSeeder::class,
            KategoriMenuSeeder::class,
            MenuSeeder::class,
            BahanBakuSeeder::class,
            ResepSeeder::class,
        ]);
    }
}
