<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LayoutKomponenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Aset Vite tidak dibutuhkan untuk menguji isi HTML
        $this->withoutVite();
    }

    /**
     * Route dummy khusus test: halaman uji yang memakai layout app, dan nama route
     * yang dipakai sidebar (dibuat sungguhan di S1-04 dan S1-05).
     */
    private function daftarkanRouteUji(bool $denganRouteSidebar = true): void
    {
        Route::middleware('web')->group(function () use ($denganRouteSidebar) {
            Route::get('/uji-layout', fn () => view('layouts.app'));

            if ($denganRouteSidebar) {
                Route::get('/uji/admin/dashboard', fn () => 'ok')->name('admin.dashboard');
                Route::get('/uji/kasir/dashboard', fn () => 'ok')->name('kasir.dashboard');
                Route::get('/uji/menu', fn () => 'ok')->name('menu.index');
                Route::post('/uji/logout', fn () => 'ok')->name('logout');
            }
        });

        // Nama route diberikan setelah route masuk daftar, jadi daftar nama perlu diperbarui
        Route::getRoutes()->refreshNameLookups();
    }

    // ---------- Layout ----------

    public function test_sidebar_admin_menampilkan_dashboard_dan_kelola_data_menu(): void
    {
        $this->daftarkanRouteUji();
        $admin = User::factory()->admin()->create(['nama' => 'Administrator']);

        $this->actingAs($admin)->get('/uji-layout')
            ->assertOk()
            ->assertSee('href="'.route('admin.dashboard').'"', false)
            ->assertSee('href="'.route('menu.index').'"', false)
            ->assertSee('Kelola Data Menu')
            ->assertDontSee('href="'.route('kasir.dashboard').'"', false)
            ->assertSee('Administrator')
            ->assertSee('Admin');
    }

    public function test_sidebar_kasir_hanya_menampilkan_dashboard(): void
    {
        $this->daftarkanRouteUji();
        $kasir = User::factory()->kasir()->create(['nama' => 'Kasir 1']);

        $this->actingAs($kasir)->get('/uji-layout')
            ->assertOk()
            ->assertSee('href="'.route('kasir.dashboard').'"', false)
            ->assertDontSee('href="'.route('admin.dashboard').'"', false)
            ->assertDontSee('href="'.route('menu.index').'"', false)
            ->assertDontSee('Kelola Data Menu')
            ->assertSee('Kasir 1');
    }

    public function test_layout_menampilkan_form_logout_dengan_csrf(): void
    {
        $this->daftarkanRouteUji();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/uji-layout')
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('Logout');
    }

    public function test_layout_tidak_error_dan_tidak_ada_tautan_jika_route_belum_ada(): void
    {
        // Tanpa route dummy: route menu.index belum ada sampai S1-05
        $this->daftarkanRouteUji(denganRouteSidebar: false);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/uji-layout')
            ->assertOk()
            ->assertDontSee('Kelola Data Menu');
    }

    // ---------- Halaman 403 ----------

    public function test_halaman_403_menampilkan_akses_ditolak_dan_tautan_dashboard_sesuai_role(): void
    {
        Route::middleware('web')->get('/uji-403', fn () => abort(403));
        $this->daftarkanRouteUji();
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)->get('/uji-403')
            ->assertForbidden()
            ->assertSee('Akses Ditolak')
            ->assertSee('Kembali ke Dashboard')
            ->assertSee('href="'.route('kasir.dashboard').'"', false);
    }

    // ---------- Komponen ----------

    public function test_button_primary_dan_danger_memakai_kelas_warna_yang_benar(): void
    {
        $this->blade('<x-button>Simpan</x-button>')
            ->assertSee('type="button"', false)
            ->assertSee('bg-primary', false)
            ->assertSee('Simpan');

        $this->blade('<x-button varian="danger" type="submit">Hapus</x-button>')
            ->assertSee('type="submit"', false)
            ->assertSee('bg-danger', false);
    }

    public function test_button_dengan_href_menjadi_tautan(): void
    {
        $this->blade('<x-button varian="outline" href="/kembali">Batal</x-button>')
            ->assertSee('<a href="/kembali"', false)
            ->assertDontSee('<button', false);
    }

    public function test_badge_aktif_dan_hidden_berisi_teks(): void
    {
        $this->blade('<x-badge varian="aktif">Aktif</x-badge>')
            ->assertSee('bg-sage', false)
            ->assertSee('Aktif');

        $this->blade('<x-badge varian="hidden">Hidden</x-badge>')
            ->assertSee('bg-hidden/20', false)
            ->assertSee('Hidden');
    }

    public function test_input_menampilkan_pesan_error_dan_garis_danger(): void
    {
        $this->withViewErrors(['nama_menu' => 'Nama menu sudah digunakan'])
            ->blade('<x-input label="Nama Menu" name="nama_menu" />')
            ->assertSee('Nama Menu')
            ->assertSee('Nama menu sudah digunakan')
            ->assertSee('border-danger', false)
            ->assertSee('aria-invalid="true"', false);
    }

    public function test_input_tanpa_error_dan_dengan_prefix(): void
    {
        $this->withViewErrors([])
            ->blade('<x-input label="Harga" name="harga" type="number" prefix="Rp" value="15000" />')
            ->assertSee('Rp')
            ->assertSee('value="15000"', false)
            ->assertSee('border-line', false)
            ->assertDontSee('border-danger', false);
    }

    public function test_select_menandai_pilihan_terpilih(): void
    {
        $this->withViewErrors([])
            ->blade(
                '<x-select label="Kategori" name="id_kategori" placeholder="Pilih kategori" :options="$opsi" selected="2" />',
                ['opsi' => [1 => 'Kopi', 2 => 'Non-Kopi']],
            )
            ->assertSee('Pilih kategori')
            ->assertSee('<option value="2" selected>Non-Kopi</option>', false);
    }

    public function test_toast_menampilkan_pesan_session_sukses_error_dan_peringatan(): void
    {
        session()->put('success', 'Menu berhasil ditambahkan');
        session()->put('error', 'Username atau password salah');
        session()->put('warning', 'Stok Susu UHT menipis, segera belanja!');

        $this->withViewErrors([])
            ->blade('<x-toast />')
            ->assertSee('Menu berhasil ditambahkan')
            ->assertSee('data-toast="sukses"', false)
            ->assertSee('Username atau password salah')
            ->assertSee('data-toast="error"', false)
            ->assertSee('Stok Susu UHT menipis, segera belanja!')
            ->assertSee('data-toast="peringatan"', false);
    }

    public function test_toast_menampilkan_error_validasi_pertama(): void
    {
        $this->withViewErrors(['username' => 'Username dan password wajib diisi'])
            ->blade('<x-toast />')
            ->assertSee('Username dan password wajib diisi')
            ->assertSee('data-toast="error"', false);
    }

    public function test_modal_konfirmasi_hapus_berisi_teks_srs_csrf_dan_method_delete(): void
    {
        $this->blade('<x-modal />')
            ->assertSee('Hapus Menu')
            ->assertSee('Yakin ingin menghapus menu ini?')
            ->assertSee('name="_token"', false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee('Batal')
            ->assertSee('bg-danger', false);
    }
}
