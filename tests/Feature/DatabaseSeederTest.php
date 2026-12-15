<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\Resep;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_seeder_membuat_akun_admin_dan_kasir(): void
    {
        $this->assertSame(2, User::count());

        $admin = User::where('username', 'admin')->first();
        $this->assertSame('Administrator', $admin->nama);
        $this->assertSame('admin', $admin->role);

        $kasir = User::where('username', 'kasir1')->first();
        $this->assertSame('Kasir 1', $kasir->nama);
        $this->assertSame('kasir', $kasir->role);
    }

    public function test_password_seeder_tersimpan_dalam_bentuk_hash(): void
    {
        $admin = User::where('username', 'admin')->first();
        $kasir = User::where('username', 'kasir1')->first();

        $this->assertNotSame('Admin#123', $admin->password);
        $this->assertTrue(Hash::check('Admin#123', $admin->password));
        $this->assertTrue(Hash::check('Kasir#123', $kasir->password));
    }

    public function test_seeder_membuat_kategori_kopi_dan_non_kopi(): void
    {
        $this->assertSame(
            ['Kopi', 'Non-Kopi'],
            KategoriMenu::orderBy('id_kategori')->pluck('nama_kategori')->all(),
        );
    }

    public function test_seeder_membuat_delapan_menu_dengan_kategori_yang_benar(): void
    {
        $this->assertSame(8, Menu::count());

        $kopi = KategoriMenu::where('nama_kategori', 'Kopi')->first();
        $nonKopi = KategoriMenu::where('nama_kategori', 'Non-Kopi')->first();
        $this->assertSame(5, $kopi->menu()->count());
        $this->assertSame(3, $nonKopi->menu()->count());

        $bomberry = Menu::where('nama_menu', 'Bomberry')->first();
        $this->assertSame('Kopi', $bomberry->kategori->nama_kategori);

        $americano = Menu::where('nama_menu', 'Americano')->first();
        $this->assertSame(15000, $americano->harga);
        $this->assertSame('Kopi', $americano->kategori->nama_kategori);

        $spPure = Menu::where('nama_menu', 'Sp Pure')->first();
        $this->assertSame(22000, $spPure->harga);
        $this->assertSame('Non-Kopi', $spPure->kategori->nama_kategori);
    }

    public function test_menu_seeder_berstatus_aktif_tanpa_gambar(): void
    {
        $this->assertSame(8, Menu::where('status', 'Aktif')->whereNull('gambar')->count());
    }

    public function test_seeder_membuat_dua_belas_bahan_baku_dari_data_pemilik(): void
    {
        $this->assertSame(12, BahanBaku::count());

        $susu = BahanBaku::where('nama_bahan', 'Susu UHT')->first();
        $this->assertSame('ml', $susu->satuan);
        $this->assertSame('20000.00', $susu->stok);
        $this->assertSame('5000.00', $susu->stok_minimum);
        $this->assertSame(19, $susu->harga_beli);

        $skm = BahanBaku::where('nama_bahan', 'SKM')->first();
        $this->assertSame('5450.00', $skm->stok);
        $this->assertSame(17, $skm->harga_beli);

        // Data awal tidak ada yang langsung menipis
        $this->assertTrue(BahanBaku::getAll()->every(fn (BahanBaku $bahan) => ! $bahan->isStokMenipis()));
    }

    public function test_seeder_membuat_resep_untuk_kedelapan_menu(): void
    {
        $this->assertSame(38, Resep::count());
        $this->assertSame(8, Resep::distinct()->count('id_menu'));

        $jumlahBahanPerMenu = Menu::withCount('resep')->pluck('resep_count', 'nama_menu')->all();
        // assertEquals: urutan menu tidak penting, yang dicek jumlah bahan per menu
        $this->assertEquals([
            'Americano' => 2,
            'Aren Latte' => 6,
            'Vanilla Latte' => 6,
            'Pinky Latte' => 6,
            'Matcha Latte' => 5,
            'Red Velvet' => 5,
            'Bomberry' => 4,
            'Sp Pure' => 4,
        ], $jumlahBahanPerMenu);
    }

    public function test_takaran_susu_magic_sudah_diuraikan_ke_bahan_mentah(): void
    {
        $arenLatte = Menu::where('nama_menu', 'Aren Latte')->first();
        $takaran = Resep::with('bahanBaku')->where('id_menu', $arenLatte->id_menu)->get()
            ->pluck('jumlah_bahan', 'bahanBaku.nama_bahan')->all();

        // 85 ml susu magic = UHT 34 ml + Creamer 8,08 g + SKM 11,05 g
        $this->assertSame('34.00', $takaran['Susu UHT']);
        $this->assertSame('8.08', $takaran['Creamer']);
        $this->assertSame('11.05', $takaran['SKM']);
        $this->assertSame('1.00', $takaran['Cup 14 oz + Tutup Strawless']);
    }

    public function test_seeder_aman_dijalankan_ulang(): void
    {
        $this->seed();

        $this->assertSame(12, BahanBaku::count());
        $this->assertSame(38, Resep::count());
        $this->assertSame(8, Menu::count());
    }
}
