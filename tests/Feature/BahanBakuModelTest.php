<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\Resep;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Pengujian function model BahanBaku dan Resep::getByBahan (class diagram SRS 4.5.2.4).
 */
class BahanBakuModelTest extends TestCase
{
    use RefreshDatabase;

    private function buatBahan(array $data = []): BahanBaku
    {
        return BahanBaku::create(array_merge([
            'nama_bahan' => 'Biji Kopi Arabika',
            'satuan' => 'gram',
            'stok' => 1000,
            'stok_minimum' => 250,
            'harga_beli' => 150,
        ], $data));
    }

    public function test_get_all_mengembalikan_semua_bahan_urut_nama(): void
    {
        $this->buatBahan(['nama_bahan' => 'Susu UHT']);
        $this->buatBahan(['nama_bahan' => 'Biji Kopi Arabika']);
        $this->buatBahan(['nama_bahan' => 'Gula Aren Cair']);

        $this->assertSame(
            ['Biji Kopi Arabika', 'Gula Aren Cair', 'Susu UHT'],
            BahanBaku::getAll()->pluck('nama_bahan')->all(),
        );
    }

    public static function dataStokMenipis(): array
    {
        return [
            'stok di bawah minimum' => [100, 250, true],
            'stok sama dengan minimum' => [250, 250, true],
            'stok di atas minimum' => [251, 250, false],
            'stok nol' => [0, 0, true],
            'desimal sama (5.50 dan 5.5)' => ['5.50', '5.5', true],
            'desimal sedikit di atas' => [5.51, 5.5, false],
        ];
    }

    #[DataProvider('dataStokMenipis')]
    public function test_is_stok_menipis(mixed $stok, mixed $stokMinimum, bool $hasil): void
    {
        $bahan = $this->buatBahan(['stok' => $stok, 'stok_minimum' => $stokMinimum]);

        // Dibaca ulang dari database supaya nilainya berupa teks decimal seperti di aplikasi
        $this->assertSame($hasil, $bahan->fresh()->isStokMenipis());
    }

    public function test_simpan_ubah_dan_hapus(): void
    {
        $bahan = new BahanBaku([
            'nama_bahan' => 'Cup Plastik 16oz',
            'satuan' => 'pcs',
            'stok' => 200,
            'stok_minimum' => 50,
            'harga_beli' => 700,
        ]);
        $this->assertTrue($bahan->simpan());
        $this->assertDatabaseHas('bahan_baku', ['nama_bahan' => 'Cup Plastik 16oz']);

        $bahan->stok = 300;
        $this->assertTrue($bahan->ubah());
        $this->assertSame('300.00', $bahan->fresh()->stok);

        $this->assertTrue($bahan->hapus());
        $this->assertDatabaseMissing('bahan_baku', ['nama_bahan' => 'Cup Plastik 16oz']);
    }

    public function test_resep_get_by_bahan_mengembalikan_resep_beserta_menu(): void
    {
        $kopi = $this->buatBahan();
        $susu = $this->buatBahan(['nama_bahan' => 'Susu UHT', 'satuan' => 'ml']);
        $kategori = KategoriMenu::create(['nama_kategori' => 'Kopi']);
        $menu = Menu::create([
            'id_kategori' => $kategori->id_kategori,
            'nama_menu' => 'Americano',
            'harga' => 15000,
            'status' => 'Aktif',
        ]);
        Resep::create(['id_menu' => $menu->id_menu, 'id_bahan_baku' => $kopi->id_bahan_baku, 'jumlah_bahan' => 18]);

        $resepKopi = Resep::getByBahan($kopi->id_bahan_baku);

        $this->assertCount(1, $resepKopi);
        $this->assertSame('Americano', $resepKopi->first()->menu->nama_menu);
        $this->assertTrue(Resep::getByBahan($susu->id_bahan_baku)->isEmpty());
    }
}
