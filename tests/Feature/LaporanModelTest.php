<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\DetailTransaksi;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\PengeluaranOperasional;
use App\Models\Resep;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pengujian function model untuk laporan (class diagram SRS 4.5.2.5):
 * Transaksi::getByPeriode, DetailTransaksi::hitungHPP / getMenuTerlaris,
 * PengeluaranOperasional::getByPeriode / getTotal.
 */
class LaporanModelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-22 21:00:00');
        // Data asli: akun, kategori, 8 menu, 12 bahan baku, resep (PRD 3.11)
        $this->seed();

        $this->admin = User::where('username', 'admin')->firstOrFail();
        $this->kasir = User::where('username', 'kasir1')->firstOrFail();
    }

    private function periode(string $awal, string $akhir): CarbonPeriod
    {
        return CarbonPeriod::create($awal, $akhir);
    }

    /**
     * Membuat satu transaksi berisi beberapa baris [nama_menu => jumlah].
     */
    private function jual(string $tanggal, array $item): Transaksi
    {
        $transaksi = Transaksi::create([
            'id_user' => $this->kasir->id_user,
            'tanggal' => $tanggal,
            'total' => 0,
            'metode_pembayaran' => 'Tunai',
        ]);

        $total = 0;
        foreach ($item as $namaMenu => $jumlah) {
            $menu = Menu::where('nama_menu', $namaMenu)->firstOrFail();
            $detail = new DetailTransaksi([
                'id_transaksi' => $transaksi->id_transaksi,
                'id_menu' => $menu->id_menu,
                'jumlah' => $jumlah,
                'harga' => $menu->harga,
            ]);
            $detail->simpan();
            $total += $detail->subtotal;
        }

        $transaksi->update(['total' => $total]);

        return $transaksi;
    }

    private function pengeluaran(string $tanggal, int $jumlah): void
    {
        PengeluaranOperasional::create([
            'id_user' => $this->admin->id_user,
            'kategori' => 'Es Batu',
            'tanggal' => $tanggal,
            'jumlah' => $jumlah,
        ]);
    }

    // ---------- Transaksi::getByPeriode ----------

    public function test_get_by_periode_transaksi_memuat_awal_dan_akhir_hari(): void
    {
        $this->jual('2026-12-20 23:59:59', ['Americano' => 1]);
        $a = $this->jual('2026-12-21 00:00:00', ['Americano' => 1]);
        $b = $this->jual('2026-12-22 23:59:59', ['Americano' => 1]);
        $this->jual('2026-12-23 00:00:00', ['Americano' => 1]);

        $hasil = Transaksi::getByPeriode($this->periode('2026-12-21', '2026-12-22'));

        $this->assertSame([$a->id_transaksi, $b->id_transaksi], $hasil->pluck('id_transaksi')->all());
    }

    // ---------- PengeluaranOperasional::getByPeriode / getTotal ----------

    public function test_pengeluaran_get_by_periode_dan_get_total(): void
    {
        $this->pengeluaran('2026-11-30', 1000);
        $this->pengeluaran('2026-12-01', 2000);
        $this->pengeluaran('2026-12-31', 3000);
        $this->pengeluaran('2027-01-01', 4000);

        $periode = $this->periode('2026-12-01', '2026-12-31');

        $this->assertSame([2000, 3000], PengeluaranOperasional::getByPeriode($periode)->pluck('jumlah')->all());
        $this->assertSame(5000, PengeluaranOperasional::getTotal($periode));
        $this->assertSame(0, PengeluaranOperasional::getTotal($this->periode('2026-10-01', '2026-10-31')));
    }

    // ---------- DetailTransaksi::hitungHPP ----------

    public function test_hpp_satu_aren_latte_dari_resep_asli_adalah_6399(): void
    {
        // 18×150 + 34×19 + 8,08×70 + 11,05×17 + 17×90 + 1×770 = 6.399,45 → 6.399
        $this->jual('2026-12-22 10:00:00', ['Aren Latte' => 1]);

        $this->assertSame(6399, DetailTransaksi::hitungHPP($this->periode('2026-12-22', '2026-12-22')));
    }

    public function test_hpp_dijumlah_tepat_dulu_lalu_dibulatkan_sekali(): void
    {
        // 3 Aren Latte = 19.198,35 → 19.198 (bukan 3 × 6.399 = 19.197)
        // + 2 Americano (18×150 + 770 = 3.470) = 6.940 → total 26.138
        $this->jual('2026-12-22 10:00:00', ['Aren Latte' => 2, 'Americano' => 2]);
        $this->jual('2026-12-22 11:00:00', ['Aren Latte' => 1]);
        // Hari lain tidak dihitung
        $this->jual('2026-12-21 11:00:00', ['Aren Latte' => 5]);

        $this->assertSame(26138, DetailTransaksi::hitungHPP($this->periode('2026-12-22', '2026-12-22')));
    }

    public function test_hpp_setengah_rupiah_dibulatkan_ke_atas(): void
    {
        $kategori = KategoriMenu::firstOrFail();
        $bahan = BahanBaku::create(['nama_bahan' => 'Uji', 'satuan' => 'gram', 'stok' => 100, 'stok_minimum' => 0, 'harga_beli' => 1]);
        $menu50 = Menu::create(['id_kategori' => $kategori->id_kategori, 'nama_menu' => 'Uji 50', 'harga' => 1000, 'status' => 'Aktif']);
        $menu49 = Menu::create(['id_kategori' => $kategori->id_kategori, 'nama_menu' => 'Uji 49', 'harga' => 1000, 'status' => 'Aktif']);
        Resep::create(['id_menu' => $menu50->id_menu, 'id_bahan_baku' => $bahan->id_bahan_baku, 'jumlah_bahan' => 0.50]);
        Resep::create(['id_menu' => $menu49->id_menu, 'id_bahan_baku' => $bahan->id_bahan_baku, 'jumlah_bahan' => 0.49]);

        $this->jual('2026-12-22 10:00:00', ['Uji 50' => 1]);
        $this->jual('2026-12-21 10:00:00', ['Uji 49' => 1]);

        $this->assertSame(1, DetailTransaksi::hitungHPP($this->periode('2026-12-22', '2026-12-22')));
        $this->assertSame(0, DetailTransaksi::hitungHPP($this->periode('2026-12-21', '2026-12-21')));
    }

    public function test_hpp_menu_tanpa_resep_dihitung_nol_dan_namanya_dilaporkan(): void
    {
        $this->jual('2026-12-22 10:00:00', ['Aren Latte' => 1, 'Americano' => 1]);
        Resep::where('id_menu', Menu::where('nama_menu', 'Americano')->value('id_menu'))->delete();

        $periode = $this->periode('2026-12-22', '2026-12-22');

        $this->assertSame(6399, DetailTransaksi::hitungHPP($periode));
        $this->assertSame(['Americano'], DetailTransaksi::getMenuTerjualTanpaResep($periode)->all());
    }

    public function test_hpp_nol_jika_tidak_ada_penjualan(): void
    {
        $periode = $this->periode('2026-12-22', '2026-12-22');

        $this->assertSame(0, DetailTransaksi::hitungHPP($periode));
        $this->assertCount(0, DetailTransaksi::getMenuTerjualTanpaResep($periode));
    }

    // ---------- DetailTransaksi::getMenuTerlaris ----------

    public function test_menu_terlaris_maksimal_5_urut_jumlah_lalu_nama(): void
    {
        $this->jual('2026-12-22 08:00:00', ['Sp Pure' => 4, 'Americano' => 2, 'Red Velvet' => 1]);
        // Bomberry dan Aren Latte seri 3 porsi → urut nama (Aren Latte dulu)
        $this->jual('2026-12-22 09:00:00', ['Bomberry' => 3, 'Aren Latte' => 2]);
        $this->jual('2026-12-22 10:00:00', ['Aren Latte' => 1, 'Matcha Latte' => 1]);
        // Hari lain tidak dihitung
        $this->jual('2026-12-21 10:00:00', ['Red Velvet' => 50]);

        $hasil = DetailTransaksi::getMenuTerlaris($this->periode('2026-12-22', '2026-12-22'));

        $this->assertSame(
            ['Sp Pure', 'Aren Latte', 'Bomberry', 'Americano', 'Matcha Latte'],
            $hasil->pluck('nama_menu')->all(),
        );
        $this->assertSame([4, 3, 3, 2, 1], $hasil->pluck('jumlah_terjual')->map(fn ($n) => (int) $n)->all());
    }

    public function test_menu_terlaris_kosong_jika_tidak_ada_penjualan(): void
    {
        $this->assertCount(0, DetailTransaksi::getMenuTerlaris($this->periode('2026-12-22', '2026-12-22')));
    }

    // ---------- S3-04 (docs/PENGUJIAN.md Sprint 3) ----------

    public function test_menu_hidden_yang_terjual_tetap_masuk_menu_terlaris(): void
    {
        $this->jual('2026-12-22 08:00:00', ['Americano' => 2, 'Aren Latte' => 1]);
        Menu::where('nama_menu', 'Americano')->update(['status' => 'Hidden']);

        $hasil = DetailTransaksi::getMenuTerlaris($this->periode('2026-12-22', '2026-12-22'));

        $this->assertSame(['Americano', 'Aren Latte'], $hasil->pluck('nama_menu')->all());
    }

    public function test_hpp_memakai_harga_beli_saat_ini(): void
    {
        $this->jual('2026-12-22 10:00:00', ['Americano' => 1]);
        $periode = $this->periode('2026-12-22', '2026-12-22');

        // 18×150 + 770 = 3.470
        $this->assertSame(3470, DetailTransaksi::hitungHPP($periode));

        // Harga beli Biji Kopi naik: 18×200 + 770 = 4.370; laporan periode lama ikut berubah (deviasi No 90)
        BahanBaku::where('nama_bahan', 'Biji Kopi')->update(['harga_beli' => 200]);
        $this->assertSame(4370, DetailTransaksi::hitungHPP($periode));
    }
}
