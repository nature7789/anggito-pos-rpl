<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Pengujian fitur Autentikasi Sistem (SCP-001).
 */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    private const PESAN_WAJIB = 'Username dan password wajib diisi';

    private const PESAN_ROLE = 'Role wajib dipilih';

    private const PESAN_SALAH = 'Username atau password salah';

    private const PESAN_BLOKIR = 'Akun diblokir sementara, coba lagi dalam 5 menit';

    private User $admin;

    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->admin = User::factory()->admin()->create([
            'nama' => 'Administrator', 'username' => 'admin', 'password' => 'Admin#123',
        ]);
        $this->kasir = User::factory()->kasir()->create([
            'nama' => 'Kasir 1', 'username' => 'kasir1', 'password' => 'Kasir#123',
        ]);
    }

    private function kirimLogin(string $username, string $password, string $role): TestResponse
    {
        return $this->from('/login')->post('/login', [
            'username' => $username,
            'password' => $password,
            'role' => $role,
        ]);
    }

    // ---------- Halaman login dan akses tamu ----------

    public function test_halaman_login_menampilkan_username_password_dan_pilihan_role(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk ke Spera POS')
            ->assertSee('name="username"', false)
            ->assertSee('name="password"', false)
            ->assertSee('value="kasir"', false)
            ->assertSee('value="admin"', false)
            ->assertSee('Admin/Pemilik');
    }

    public function test_halaman_utama_diarahkan_ke_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_tamu_yang_membuka_dashboard_diarahkan_ke_login(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/kasir/dashboard')->assertRedirect('/login');
    }

    // ---------- Login berhasil ----------

    public function test_admin_berhasil_login_dan_diarahkan_ke_dashboard_admin(): void
    {
        $this->kirimLogin('admin', 'Admin#123', 'admin')
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_kasir_berhasil_login_dan_diarahkan_ke_dashboard_kasir(): void
    {
        $this->kirimLogin('kasir1', 'Kasir#123', 'kasir')
            ->assertRedirect(route('kasir.dashboard'));

        $this->assertAuthenticatedAs($this->kasir);
    }

    public function test_login_berhasil_membuat_ulang_id_session(): void
    {
        // Browser mengirim cookie session lama yang sama di setiap permintaan
        $idLama = str_repeat('a', 40);
        $cookieSession = [config('session.cookie') => $idLama];

        // Pembanding: login gagal tidak mengganti ID session
        $this->withCookies($cookieSession)->kirimLogin('admin', 'Salah#123', 'admin');
        $this->assertSame($idLama, session()->getId());

        // Login berhasil: ID session dibuat ulang (mencegah session fixation, SRS 5.1.3)
        $this->withCookies($cookieSession)->kirimLogin('admin', 'Admin#123', 'admin')
            ->assertRedirect(route('admin.dashboard'));
        $this->assertNotSame($idLama, session()->getId());
        $this->assertAuthenticatedAs($this->admin);
    }

    // ---------- Login gagal ----------

    public function test_password_salah_menampilkan_pesan_username_atau_password_salah(): void
    {
        $this->kirimLogin('admin', 'Salah#123', 'admin')
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['username' => self::PESAN_SALAH]);

        $this->assertGuest();
    }

    public function test_username_tidak_terdaftar_menampilkan_pesan_yang_sama(): void
    {
        $this->kirimLogin('tidakada', 'Admin#123', 'admin')
            ->assertSessionHasErrors(['username' => self::PESAN_SALAH]);

        $this->assertGuest();
    }

    public function test_role_tidak_cocok_dianggap_login_gagal(): void
    {
        // Akun admin, tetapi memilih role Kasir
        $this->kirimLogin('admin', 'Admin#123', 'kasir')
            ->assertSessionHasErrors(['username' => self::PESAN_SALAH]);

        $this->assertGuest();
    }

    public function test_username_dan_password_kosong_menampilkan_pesan_wajib_diisi(): void
    {
        $this->kirimLogin('', '', 'admin')
            ->assertSessionHasErrors([
                'username' => self::PESAN_WAJIB,
                'password' => self::PESAN_WAJIB,
            ]);

        $this->assertGuest();
    }

    public function test_role_tidak_dipilih_menampilkan_pesan_role_wajib_dipilih(): void
    {
        $this->from('/login')->post('/login', ['username' => 'admin', 'password' => 'Admin#123'])
            ->assertSessionHasErrors(['role' => self::PESAN_ROLE])
            ->assertSessionDoesntHaveErrors(['username', 'password']);

        $this->assertGuest();
    }

    public function test_role_di_luar_pilihan_ditolak(): void
    {
        $this->kirimLogin('admin', 'Admin#123', 'superadmin')
            ->assertSessionHasErrors(['role' => self::PESAN_ROLE]);

        $this->assertGuest();
    }

    public function test_input_username_dan_role_tetap_terisi_setelah_gagal_tetapi_password_tidak(): void
    {
        $this->kirimLogin('admin', 'Salah#123', 'admin')
            ->assertSessionHasInput('username', 'admin')
            ->assertSessionHasInput('role', 'admin')
            ->assertSessionMissing('_old_input.password');
    }

    // ---------- Blokir 3 kali gagal / 5 menit ----------

    public function test_kegagalan_ketiga_memblokir_dan_menampilkan_pesan_blokir(): void
    {
        $this->kirimLogin('admin', 'Salah#1', 'admin')->assertSessionHasErrors(['username' => self::PESAN_SALAH]);
        $this->kirimLogin('admin', 'Salah#2', 'admin')->assertSessionHasErrors(['username' => self::PESAN_SALAH]);
        $this->kirimLogin('admin', 'Salah#3', 'admin')->assertSessionHasErrors(['username' => self::PESAN_BLOKIR]);
    }

    public function test_saat_terblokir_password_benar_tetap_ditolak(): void
    {
        foreach (['Salah#1', 'Salah#2', 'Salah#3'] as $passwordSalah) {
            $this->kirimLogin('admin', $passwordSalah, 'admin');
        }

        $this->kirimLogin('admin', 'Admin#123', 'admin')
            ->assertSessionHasErrors(['username' => self::PESAN_BLOKIR]);

        $this->assertGuest();
    }

    public function test_setelah_5_menit_bisa_login_kembali(): void
    {
        foreach (['Salah#1', 'Salah#2', 'Salah#3'] as $passwordSalah) {
            $this->kirimLogin('admin', $passwordSalah, 'admin');
        }

        // 4 menit 59 detik: masih terblokir
        $this->travel(299)->seconds();
        $this->kirimLogin('admin', 'Admin#123', 'admin')
            ->assertSessionHasErrors(['username' => self::PESAN_BLOKIR]);

        // Lewat 5 menit: boleh login
        $this->travel(2)->seconds();
        $this->kirimLogin('admin', 'Admin#123', 'admin')
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_blokir_5_menit_dihitung_dari_kegagalan_ketiga(): void
    {
        // Gagal pada menit 0, menit 4, dan menit 4,5
        $this->kirimLogin('admin', 'Salah#1', 'admin');
        $this->travel(4)->minutes();
        $this->kirimLogin('admin', 'Salah#2', 'admin');
        $this->travel(30)->seconds();
        $this->kirimLogin('admin', 'Salah#3', 'admin')->assertSessionHasErrors(['username' => self::PESAN_BLOKIR]);

        // 4 menit setelah kegagalan ketiga: masih terblokir
        $this->travel(4)->minutes();
        $this->kirimLogin('admin', 'Admin#123', 'admin')
            ->assertSessionHasErrors(['username' => self::PESAN_BLOKIR]);
    }

    public function test_login_berhasil_mengosongkan_hitungan_gagal(): void
    {
        $this->kirimLogin('admin', 'Salah#1', 'admin');
        $this->kirimLogin('admin', 'Salah#2', 'admin');
        $this->kirimLogin('admin', 'Admin#123', 'admin')->assertRedirect(route('admin.dashboard'));
        $this->post('/logout');

        // Hitungan mulai dari 0 lagi: dua kegagalan berikutnya belum memblokir
        $this->kirimLogin('admin', 'Salah#3', 'admin')->assertSessionHasErrors(['username' => self::PESAN_SALAH]);
        $this->kirimLogin('admin', 'Salah#4', 'admin')->assertSessionHasErrors(['username' => self::PESAN_SALAH]);
    }

    public function test_blokir_hanya_berlaku_untuk_username_yang_gagal(): void
    {
        foreach (['Salah#1', 'Salah#2', 'Salah#3'] as $passwordSalah) {
            $this->kirimLogin('admin', $passwordSalah, 'admin');
        }

        $this->kirimLogin('kasir1', 'Kasir#123', 'kasir')
            ->assertRedirect(route('kasir.dashboard'));
    }

    public function test_blokir_tidak_bisa_diakali_dengan_huruf_besar(): void
    {
        foreach (['Salah#1', 'Salah#2', 'Salah#3'] as $passwordSalah) {
            $this->kirimLogin('admin', $passwordSalah, 'admin');
        }

        $this->kirimLogin('ADMIN', 'Admin#123', 'admin')
            ->assertSessionHasErrors(['username' => self::PESAN_BLOKIR]);
    }

    // ---------- Logout ----------

    public function test_logout_mengakhiri_session_dan_kembali_ke_login(): void
    {
        $this->actingAs($this->admin)
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->get('/admin/dashboard')->assertRedirect('/login');
    }

    public function test_tamu_tidak_bisa_memanggil_logout(): void
    {
        $this->post('/logout')->assertRedirect('/login');
    }

    // ---------- Hak akses per role ----------

    public function test_kasir_yang_membuka_dashboard_admin_mendapat_403(): void
    {
        $this->actingAs($this->kasir)
            ->get('/admin/dashboard')
            ->assertForbidden()
            ->assertSee('Akses Ditolak');
    }

    public function test_admin_yang_membuka_dashboard_kasir_mendapat_403(): void
    {
        $this->actingAs($this->admin)
            ->get('/kasir/dashboard')
            ->assertForbidden();
    }

    public function test_pengguna_yang_sudah_login_dan_membuka_login_diarahkan_ke_dashboardnya(): void
    {
        $this->actingAs($this->admin)->get('/login')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($this->kasir)->get('/login')->assertRedirect(route('kasir.dashboard'));
    }

    // ---------- Dashboard ----------

    public function test_dashboard_admin_menampilkan_sambutan_dan_menu_admin(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Admin')
            ->assertSee('Selamat datang, Administrator')
            ->assertSee('Admin/Pemilik');
    }

    public function test_dashboard_kasir_menampilkan_sambutan_kasir(): void
    {
        $this->actingAs($this->kasir)
            ->get('/kasir/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Kasir')
            ->assertSee('Selamat datang, Kasir 1');
    }
}
