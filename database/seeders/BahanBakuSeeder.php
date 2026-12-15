<?php

namespace Database\Seeders;

use App\Models\BahanBaku;
use Illuminate\Database\Seeder;

class BahanBakuSeeder extends Seeder
{
    /**
     * Bahan baku awal dari data pemilik Spera (PRD 3.11).
     * harga_beli = harga per satu satuan (per gram / ml / pcs), dibulatkan ke rupiah.
     * Stok Matcha Bubuk dan Bubuk Red Velvet masih perkiraan.
     * Menjalankan ulang seeder ini mengembalikan stok ke nilai awal di bawah.
     */
    public function run(): void
    {
        // nama_bahan => [satuan, stok, stok_minimum, harga_beli]
        $daftarBahan = [
            'Biji Kopi' => ['gram', 10000, 1000, 150],
            'Susu UHT' => ['ml', 20000, 5000, 19],
            'Creamer' => ['gram', 6000, 2000, 70],
            'SKM' => ['gram', 5450, 2180, 17],
            'Cup 14 oz + Tutup Strawless' => ['pcs', 1000, 200, 770],
            'Sirup Gula Aren' => ['ml', 3000, 1000, 90],
            'Sirup Vanilla' => ['ml', 3000, 1000, 70],
            'Sirup Strawberry' => ['ml', 3000, 1000, 90],
            'Sirup Lagoon' => ['ml', 3000, 1000, 95],
            'Matcha Bubuk' => ['gram', 1000, 250, 145],
            'Bubuk Red Velvet' => ['gram', 1000, 250, 65],
            'Jeruk Nipis Soda' => ['ml', 7000, 1750, 14],
        ];

        foreach ($daftarBahan as $namaBahan => [$satuan, $stok, $stokMinimum, $hargaBeli]) {
            BahanBaku::updateOrCreate(
                ['nama_bahan' => $namaBahan],
                [
                    'satuan' => $satuan,
                    'stok' => $stok,
                    'stok_minimum' => $stokMinimum,
                    'harga_beli' => $hargaBeli,
                ],
            );
        }
    }
}
