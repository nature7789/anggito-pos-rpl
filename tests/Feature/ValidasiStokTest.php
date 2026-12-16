<?php

namespace Tests\Feature;

use App\Http\Controllers\ValidasiStokController;
use App\Models\BahanBaku;
use App\Models\DetailTransaksi;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\Resep;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pengujian ValidasiStokController (class diagram SRS 4.5.2.2).
 */
class ValidasiStokTest extends TestCase
{
    use RefreshDatabase;

    private BahanBaku $kopi;

    private BahanBaku $susu;

    private Menu $americano;

    private Menu $aren;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kopi = $this->buatBahan('Biji Kopi', 100);
        $this->susu = $this->buatBahan('Susu UHT', 50);

        $this->americano = $this->buatMenu('Americano', [$this->kopi->id_bahan_baku => 18]);
        $this->aren = $this->buatMenu('Aren Latte', [$this->kopi->id_bahan_baku => 18, $this->susu->id_bahan_baku => 8.08]);
    }

    private function buatBahan(string $nama, float $stok): BahanBaku
    {
        return BahanBaku::create(['nama_bahan' => $nama, 'satuan' => 'gram', 'stok' => $stok, 'stok_minimum' => 0, 'harga_beli' => 100]);
    }

    private function buatMenu(string $nama, array $resep): Menu
    {
        $kategori = KategoriMenu::firstOrCreate(['nama_kategori' => 'Kopi']);
        $menu = Menu::create(['id_kategori' => $kategori->id_kategori, 'nama_menu' => $nama, 'harga' => 15000, 'gambar' => null, 'status' => 'Aktif']);

        foreach ($resep as $idBahan => $jumlah) {
            Resep::create(['id_menu' => $menu->id_menu, 'id_bahan_baku' => $idBahan, 'jumlah_bahan' => $jumlah]);
        }

        return $menu;
    }

    private function validasi(): ValidasiStokController
    {
        return new ValidasiStokController();
    }

    public function test_batas_stok_tepat_cukup_dan_kurang(): void
    {
        // Biji Kopi 100 gram, Americano 18 gram: 5 porsi = 90 (cukup), 6 porsi = 108 (kurang)
        $validasi = $this->validasi();

        $this->assertTrue($validasi->validasiStok($this->americano->id_menu, 5));
        $this->assertNull($validasi->getBahanKurang());

        $this->assertFalse($validasi->validasiStok($this->americano->id_menu, 6));
        $this->assertSame('Biji Kopi', $validasi->getBahanKurang());
    }

    public function test_stok_sama_dengan_kebutuhan_dianggap_cukup(): void
    {
        $this->susu->update(['stok' => 24.24]);

        $this->assertTrue($this->validasi()->validasiStok($this->aren->id_menu, 3));
        $this->assertFalse($this->validasi()->validasiStok($this->aren->id_menu, 4));
    }

    public function test_menu_tanpa_resep_tidak_valid_tanpa_nama_bahan(): void
    {
        $menu = $this->buatMenu('Menu Baru', []);
        $validasi = $this->validasi();

        $this->assertFalse($validasi->validasiStok($menu->id_menu, 1));
        $this->assertNull($validasi->getBahanKurang());
    }

    public function test_kebutuhan_menu_lain_di_keranjang_ikut_dihitung(): void
    {
        // 4 Americano di keranjang = 72 gram kopi; sisa 28 gram → Aren Latte 1 porsi (18) cukup, 2 porsi (36) kurang
        session()->put('keranjang', ['a' => $this->baris($this->americano, 4)]);

        $this->assertTrue($this->validasi()->validasiStok($this->aren->id_menu, 1));
        $validasi = $this->validasi();
        $this->assertFalse($validasi->validasiStok($this->aren->id_menu, 2));
        $this->assertSame('Biji Kopi', $validasi->getBahanKurang());
    }

    public function test_beberapa_baris_menu_lain_dijumlahkan(): void
    {
        // Americano 2 baris (2 + 2 catatan berbeda) = 4 porsi = 72 gram; sisa 28 → Aren 1 porsi saja
        session()->put('keranjang', [
            'a' => $this->baris($this->americano, 2, 'kurang gula'),
            'b' => $this->baris($this->americano, 2, 'tanpa es'),
        ]);

        $this->assertTrue($this->validasi()->validasiStok($this->aren->id_menu, 1));
        $this->assertFalse($this->validasi()->validasiStok($this->aren->id_menu, 2));
    }

    public function test_jumlah_menu_itu_sendiri_di_keranjang_tidak_dihitung_dua_kali(): void
    {
        // qty sudah berisi total menu ini (semua barisnya), jadi baris menu yang sama diabaikan
        session()->put('keranjang', [
            'a' => $this->baris($this->americano, 3, 'kurang gula'),
            'b' => $this->baris($this->americano, 2),
        ]);

        $this->assertTrue($this->validasi()->validasiStok($this->americano->id_menu, 5));
    }

    // Basis path validasiStok() jalur 7: bahan pertama (Biji Kopi) lolos, loop berlanjut, bahan kedua (Susu UHT) kurang
    public function test_bahan_kedua_kurang_setelah_bahan_pertama_cukup(): void
    {
        $this->susu->update(['stok' => 8]);
        $validasi = $this->validasi();

        // Aren Latte 1 porsi: kopi 18 dari 100 (cukup), susu 8,08 dari 8 (kurang)
        $this->assertFalse($validasi->validasiStok($this->aren->id_menu, 1));
        $this->assertSame('Susu UHT', $validasi->getBahanKurang());
    }

    // Basis path validasiStok() jalur 8: bahan menu lain yang tidak dipakai menu ini tidak ikut dihitung
    public function test_bahan_menu_lain_yang_tidak_dipakai_menu_ini_diabaikan(): void
    {
        // Aren Latte di keranjang memakai susu yang stoknya 0, tetapi Americano tidak memakai susu
        $this->susu->update(['stok' => 0]);
        session()->put('keranjang', ['a' => $this->baris($this->aren, 1)]);

        // Kopi: 1 Aren (18) + 4 Americano (72) = 90 dari 100 → cukup
        $validasi = $this->validasi();
        $this->assertTrue($validasi->validasiStok($this->americano->id_menu, 4));
        $this->assertNull($validasi->getBahanKurang());
    }

    // Basis path validasiStok() jalur 9: menu lain di keranjang tanpa resep tidak menambah kebutuhan
    public function test_menu_lain_tanpa_resep_di_keranjang_tidak_menambah_kebutuhan(): void
    {
        $menuTanpaResep = $this->buatMenu('Menu Baru', []);
        session()->put('keranjang', ['a' => $this->baris($menuTanpaResep, 3)]);

        // Americano 5 porsi = 90 dari 100 gram kopi → cukup
        $this->assertTrue($this->validasi()->validasiStok($this->americano->id_menu, 5));
    }

    private function baris(Menu $menu, int $jumlah, ?string $catatan = null): array
    {
        return ['id_menu' => $menu->id_menu, 'jumlah' => $jumlah, 'catatan' => $catatan];
    }

    public function test_kurangi_stok_sesuai_detail_transaksi(): void
    {
        $user = User::factory()->kasir()->create();
        $transaksi = Transaksi::create(['id_user' => $user->id_user, 'tanggal' => now(), 'total' => 45000, 'metode_pembayaran' => 'Tunai']);
        DetailTransaksi::create(['id_transaksi' => $transaksi->id_transaksi, 'id_menu' => $this->americano->id_menu, 'jumlah' => 1, 'harga' => 15000, 'subtotal' => 15000]);
        DetailTransaksi::create(['id_transaksi' => $transaksi->id_transaksi, 'id_menu' => $this->aren->id_menu, 'jumlah' => 2, 'harga' => 15000, 'subtotal' => 30000]);

        $this->validasi()->kurangiStok($transaksi->id_transaksi);

        // Kopi: 100 − 18 − 2×18 = 46; Susu: 50 − 2×8.08 = 33.84
        $this->assertSame('46.00', $this->kopi->fresh()->stok);
        $this->assertSame('33.84', $this->susu->fresh()->stok);
    }
}
