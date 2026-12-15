<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Autentikasi Sistem (SCP-001), sesuai class diagram SRS 4.5.2.1.
 */
class AuthController extends Controller
{
    private int $maxPercobaan = 3;

    private int $durasiBlokir = 5; // menit

    /**
     * Menampilkan halaman login (LoginView).
     */
    public function showLogin(): View
    {
        return view('auth.login');
    }

    /**
     * Memproses login: validasi input, cek blokir, cek kredensial + role, lalu arahkan.
     */
    public function login(Request $request): RedirectResponse
    {
        // Validasi server (SRS 6.2 a.1)
        $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
            'role' => ['required', Rule::in(['kasir', 'admin'])],
        ], [
            'username.required' => 'Username dan password wajib diisi',
            'username.string' => 'Username dan password wajib diisi',
            'password.required' => 'Username dan password wajib diisi',
            'password.string' => 'Username dan password wajib diisi',
            'role.required' => 'Role wajib dipilih',
            'role.in' => 'Role wajib dipilih',
        ]);

        $username = $request->input('username');
        $password = $request->input('password');
        $role = $request->input('role');

        // Akun sedang diblokir: password benar pun tetap ditolak (SRS 5.1.3 c)
        if ($this->cekBlokirLogin($username)) {
            return back()
                ->withErrors(['username' => 'Akun diblokir sementara, coba lagi dalam 5 menit'])
                ->onlyInput('username', 'role');
        }

        if ($this->validasiKredensial($username, $password)) {
            $user = User::cariByUsername($username);

            // Role yang dipilih harus sama dengan role akun (PRD 4.1 poin 2)
            if ($user->getRole() === $role) {
                // Login berhasil mengosongkan hitungan gagal
                RateLimiter::clear('login-gagal:'.Str::lower($username));

                Auth::login($user);
                // Buat ulang ID session untuk mencegah session fixation
                $request->session()->regenerate();

                return $this->arahkanByRole($user->getRole());
            }
        }

        // Username, password, atau role salah: dihitung sebagai satu kali gagal
        $this->catatPercobaanGagal($username);

        // Kegagalan ke-3 langsung memblokir dan menampilkan pesan blokir (SRS 6.2 a.3)
        if ($this->cekBlokirLogin($username)) {
            return back()
                ->withErrors(['username' => 'Akun diblokir sementara, coba lagi dalam 5 menit'])
                ->onlyInput('username', 'role');
        }

        return back()
            ->withErrors(['username' => 'Username atau password salah'])
            ->onlyInput('username', 'role');
    }

    /**
     * Logout: akhiri session, buat ulang token CSRF, kembali ke halaman login.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Mengecek username terdaftar dan password cocok dengan hash di database.
     */
    private function validasiKredensial(string $username, string $password): bool
    {
        $user = User::cariByUsername($username);

        return $user !== null && $user->verifikasiPassword($password);
    }

    /**
     * Mengecek apakah username sedang diblokir.
     * Kunci blokir dibuat saat kegagalan ke-3 dan berlaku selama $durasiBlokir menit.
     */
    private function cekBlokirLogin(string $username): bool
    {
        return RateLimiter::tooManyAttempts('login-blokir:'.Str::lower($username), 1);
    }

    /**
     * Menambah hitungan gagal. Pada kegagalan ke-$maxPercobaan berturut-turut,
     * hitungan dikosongkan dan kunci blokir dibuat selama $durasiBlokir menit.
     */
    private function catatPercobaanGagal(string $username): void
    {
        // Username dibuat huruf kecil agar blokir tidak bisa diakali dengan "ADMIN"
        $kunciPercobaan = 'login-gagal:'.Str::lower($username);

        // Hitungan bertahan sampai login berhasil atau terblokir (secara teknis 24 jam)
        RateLimiter::hit($kunciPercobaan, 60 * 60 * 24);

        if (RateLimiter::attempts($kunciPercobaan) >= $this->maxPercobaan) {
            RateLimiter::clear($kunciPercobaan);
            RateLimiter::hit('login-blokir:'.Str::lower($username), $this->durasiBlokir * 60);
        }
    }

    /**
     * Mengarahkan pengguna ke dashboard sesuai role (SCP-001 d).
     */
    private function arahkanByRole(string $role): RedirectResponse
    {
        return $role === 'admin'
            ? redirect()->route('admin.dashboard')
            : redirect()->route('kasir.dashboard');
    }
}
