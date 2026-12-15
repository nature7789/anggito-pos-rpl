<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\Resep;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pengujian method model Resep dan Menu::getMenuTanpaResep() (class diagram SRS 4.5.2.4).
 */
class ResepModelTest extends TestCase
{
    use RefreshDatabase;

    private function buatMenu(string $nama, string $status = 'Aktif'): Menu
    {
        $kategori = KategoriMenu::firstOrCreate(['nama_kategori' => 'Kopi']);

        return Menu::create([
            'id_kategori' => $kategori->id_kategori,
            'nama_menu' => $nama,
            'harga' => 15000,
            'gambar' => null,
            'status' => $status,
        ]);
    }

    private function buatBahan(string $nama): BahanBaku
    {
        return BahanBaku::create([
            'nama_bahan' => $nama,
            'satuan' => 'gram',
            'stok' => 1000,
            'stok_minimum' => 100,
            'harga_beli' => 100,
        ]);
    }

    public function test_simpan_ubah_hapus_resep(): void
    {
        $menu = $this->buatMenu('Americano');
        $bahan = $this->buatBahan('Biji Kopi');

        $resep = new Resep(['id_menu' => $menu->id_menu, 'id_bahan_baku' => $bahan->id_bahan_baku, 'jumlah_bahan' => 18]);
        $this->assertTrue($resep->simpan());
        $this->assertDatabaseHas('resep', ['id_menu' => $menu->id_menu, 'jumlah_bahan' => 18]);

        $resep->jumlah_bahan = 20.5;
        $this->assertTrue($resep->ubah());
        $this->assertSame('20.50', $resep->fresh()->jumlah_bahan);

        $this->assertTrue($resep->hapus());
        $this->assertDatabaseCount('resep', 0);
    }

    public function test_get_by_menu_hanya_mengambil_resep_menu_itu_sesuai_urutan_input(): void
    {
        $aren = $this->buatMenu('Aren Latte');
        $americano = $this->buatMenu('Americano');
        $susu = $this->buatBahan('Susu UHT');
        $kopi = $this->buatBahan('Biji Kopi');

        Resep::create(['id_menu' => $aren->id_menu, 'id_bahan_baku' => $susu->id_bahan_baku, 'jumlah_bahan' => 34]);
        Resep::create(['id_menu' => $americano->id_menu, 'id_bahan_baku' => $kopi->id_bahan_baku, 'jumlah_bahan' => 18]);
        Resep::create(['id_menu' => $aren->id_menu, 'id_bahan_baku' => $kopi->id_bahan_baku, 'jumlah_bahan' => 18]);

        $hasil = Resep::getByMenu($aren->id_menu);

        $this->assertSame(['Susu UHT', 'Biji Kopi'], $hasil->pluck('bahanBaku.nama_bahan')->all());
        $this->assertTrue($hasil->first()->relationLoaded('bahanBaku'));
        $this->assertCount(0, Resep::getByMenu(999));
    }

    public function test_get_menu_tanpa_resep_termasuk_menu_hidden_dan_urut_nama(): void
    {
        $bahan = $this->buatBahan('Biji Kopi');
        $sudah = $this->buatMenu('Americano');
        $this->buatMenu('Red Velvet', 'Hidden');
        $this->buatMenu('Matcha Latte');

        Resep::create(['id_menu' => $sudah->id_menu, 'id_bahan_baku' => $bahan->id_bahan_baku, 'jumlah_bahan' => 18]);

        $hasil = Menu::getMenuTanpaResep();

        $this->assertSame(['Matcha Latte', 'Red Velvet'], $hasil->pluck('nama_menu')->all());
        $this->assertTrue($hasil->first()->relationLoaded('kategori'));
    }
}
