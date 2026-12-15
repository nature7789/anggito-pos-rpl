<?php

namespace Tests\Feature;

use App\Models\KategoriMenu;
use App\Models\Menu;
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
        $this->assertSame(4, $kopi->menu()->count());
        $this->assertSame(4, $nonKopi->menu()->count());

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
}
