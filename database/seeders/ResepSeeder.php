<?php

namespace Database\Seeders;

use App\Models\BahanBaku;
use App\Models\Menu;
use App\Models\Resep;
use Illuminate\Database\Seeder;

class ResepSeeder extends Seeder
{
    /**
     * Resep 8 menu awal dari data pemilik Spera (PRD 3.11).
     * Susu magic sudah diuraikan ke bahan mentahnya:
     * 1 ml susu magic = Susu UHT 0,4 ml + Creamer 0,095 g + SKM 0,13 g.
     * Air tidak dicatat sebagai bahan (biaya galon masuk pengeluaran operasional, Sprint 3).
     */
    public function run(): void
    {
        $cup = 'Cup 14 oz + Tutup Strawless';

        // nama_menu => [nama_bahan => jumlah_bahan]
        $daftarResep = [
            'Americano' => [
                'Biji Kopi' => 18,
                $cup => 1,
            ],
            // 85 ml susu magic
            'Aren Latte' => [
                'Biji Kopi' => 18,
                'Susu UHT' => 34,
                'Creamer' => 8.08,
                'SKM' => 11.05,
                'Sirup Gula Aren' => 17,
                $cup => 1,
            ],
            'Vanilla Latte' => [
                'Biji Kopi' => 18,
                'Susu UHT' => 34,
                'Creamer' => 8.08,
                'SKM' => 11.05,
                'Sirup Vanilla' => 17,
                $cup => 1,
            ],
            'Pinky Latte' => [
                'Biji Kopi' => 18,
                'Susu UHT' => 34,
                'Creamer' => 8.08,
                'SKM' => 11.05,
                'Sirup Strawberry' => 17,
                $cup => 1,
            ],
            // 90 ml susu magic
            'Matcha Latte' => [
                'Matcha Bubuk' => 35,
                'Susu UHT' => 36,
                'Creamer' => 8.55,
                'SKM' => 11.70,
                $cup => 1,
            ],
            // 40 ml susu magic
            'Red Velvet' => [
                'Bubuk Red Velvet' => 35,
                'Susu UHT' => 16,
                'Creamer' => 3.80,
                'SKM' => 5.20,
                $cup => 1,
            ],
            'Bomberry' => [
                'Biji Kopi' => 18,
                'Jeruk Nipis Soda' => 60,
                'Sirup Strawberry' => 17,
                $cup => 1,
            ],
            'Sp Pure' => [
                'Sirup Strawberry' => 17,
                'Sirup Lagoon' => 17,
                'Jeruk Nipis Soda' => 60,
                $cup => 1,
            ],
        ];

        foreach ($daftarResep as $namaMenu => $takaran) {
            $menu = Menu::where('nama_menu', $namaMenu)->first();

            // Menu yang sudah diganti nama atau dihapus admin dilewati
            if (! $menu) {
                $this->command?->warn("Menu {$namaMenu} tidak ditemukan, resepnya dilewati.");

                continue;
            }

            foreach ($takaran as $namaBahan => $jumlahBahan) {
                $bahan = BahanBaku::where('nama_bahan', $namaBahan)->firstOrFail();

                Resep::updateOrCreate(
                    ['id_menu' => $menu->id_menu, 'id_bahan_baku' => $bahan->id_bahan_baku],
                    ['jumlah_bahan' => $jumlahBahan],
                );
            }
        }
    }
}
