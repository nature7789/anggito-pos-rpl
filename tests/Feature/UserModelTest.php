<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pengujian function model User (class diagram SRS 4.5.2.1).
 */
class UserModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_cari_by_username_mengembalikan_user_yang_terdaftar(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'admin']);

        $this->assertTrue($admin->is(User::cariByUsername('admin')));
    }

    public function test_cari_by_username_mengembalikan_null_jika_tidak_terdaftar(): void
    {
        $this->assertNull(User::cariByUsername('tidakada'));
    }

    public function test_verifikasi_password_benar_dan_salah(): void
    {
        $user = User::factory()->create(['password' => 'Kasir#123']);

        $this->assertTrue($user->verifikasiPassword('Kasir#123'));
        $this->assertFalse($user->verifikasiPassword('Salah#123'));
    }

    public function test_get_role_mengembalikan_role_akun(): void
    {
        $this->assertSame('admin', User::factory()->admin()->create()->getRole());
        $this->assertSame('kasir', User::factory()->kasir()->create()->getRole());
    }
}
