<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Akun awal sesuai PRD 3.11. Password di-hash otomatis oleh cast 'hashed'.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['username' => 'admin'],
            ['nama' => 'Administrator', 'password' => 'Admin#123', 'role' => 'admin'],
        );

        User::updateOrCreate(
            ['username' => 'kasir1'],
            ['nama' => 'Kasir 1', 'password' => 'Kasir#123', 'role' => 'kasir'],
        );
    }
}
