<?php

namespace Tests\Feature;

use App\Models\DetailTransaksi;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Pengujian function model Menu, KategoriMenu, DetailTransaksi (class diagram SRS 4.5.2.3).
 */
class MenuModelTest extends TestCase
{
    use RefreshDatabase;

    private KategoriMenu $kopi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->kopi = KategoriMenu::create(['nama_kategori' => 'Kopi']);
    }

    private function buatMenu(string $nama, string $status = 'Aktif'): Menu
    {
        return Menu::create([
            'id_kategori' => $this->kopi->id_kategori,
            'nama_menu' => $nama,
            'harga' => 15000,
            'status' => $status,
        ]);
    }

    public function test_get_all_mengembalikan_semua_menu_termasuk_hidden_beserta_kategori(): void
    {
        $this->buatMenu('Vanilla Latte');
        $this->buatMenu('Americano', 'Hidden');

        $semua = Menu::getAll();

        $this->assertSame(['Americano', 'Vanilla Latte'], $semua->pluck('nama_menu')->all());
        $this->assertTrue($semua->first()->relationLoaded('kategori'));
    }

    public function test_get_menu_aktif_tidak_menyertakan_menu_hidden(): void
    {
        $this->buatMenu('Americano');
        $this->buatMenu('Pinky Latte', 'Hidden');

        $this->assertSame(['Americano'], Menu::getMenuAktif()->pluck('nama_menu')->all());
    }

    public function test_cari_by_id_menemukan_menu_dan_gagal_jika_tidak_ada(): void
    {
        $menu = $this->buatMenu('Americano');

        $this->assertTrue($menu->is(Menu::cariById($menu->id_menu)));

        $this->expectException(ModelNotFoundException::class);
        Menu::cariById(999);
    }

    public function test_set_status_mengubah_status_menu(): void
    {
        $menu = $this->buatMenu('Americano');

        $menu->setStatus('Hidden');

        $this->assertSame('Hidden', $menu->refresh()->status);
    }

    public function test_kategori_get_all_mengembalikan_kategori_berurutan(): void
    {
        KategoriMenu::create(['nama_kategori' => 'Non-Kopi']);

        $this->assertSame(['Kopi', 'Non-Kopi'], KategoriMenu::getAll()->pluck('nama_kategori')->all());
    }

    public function test_cek_menu_dipakai_true_jika_ada_di_detail_transaksi(): void
    {
        $dipakai = $this->buatMenu('Americano');
        $belum = $this->buatMenu('Aren Latte');
        $kasir = User::factory()->kasir()->create();

        $idTransaksi = DB::table('transaksi')->insertGetId([
            'id_user' => $kasir->id_user, 'tanggal' => now(), 'total' => 15000,
            'metode_pembayaran' => 'QRIS', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('detail_transaksi')->insert([
            'id_transaksi' => $idTransaksi, 'id_menu' => $dipakai->id_menu, 'jumlah' => 1,
            'harga' => 15000, 'subtotal' => 15000, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->assertTrue(DetailTransaksi::cekMenuDipakai($dipakai->id_menu));
        $this->assertFalse(DetailTransaksi::cekMenuDipakai($belum->id_menu));
    }
}
