<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

#[Fillable(['nama', 'username', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $table = 'users';

    protected $primaryKey = 'id_user';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // Password otomatis di-hash bcrypt saat disimpan
            'password' => 'hashed',
        ];
    }

    /**
     * Mencari akun berdasarkan username (class diagram 4.5.2.1).
     * Mengembalikan null jika username tidak terdaftar.
     */
    public static function cariByUsername(string $username): ?User
    {
        return static::where('username', $username)->first();
    }

    /**
     * Mencocokkan password yang diketik dengan hash bcrypt di database.
     */
    public function verifikasiPassword(string $password): bool
    {
        return Hash::check($password, $this->password);
    }

    public function getRole(): string
    {
        return $this->role;
    }

    // Relasi "melakukan": satu pengguna mencatat banyak transaksi
    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'id_user', 'id_user');
    }

    // Relasi: satu pengguna (admin) melakukan banyak tutup kasir
    public function tutupKasir(): HasMany
    {
        return $this->hasMany(TutupKasir::class, 'id_user', 'id_user');
    }

    // Relasi: satu pengguna (admin) mencatat banyak pengeluaran operasional
    public function pengeluaranOperasional(): HasMany
    {
        return $this->hasMany(PengeluaranOperasional::class, 'id_user', 'id_user');
    }
}
