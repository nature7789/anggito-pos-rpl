<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            // huruf kecil + angka, 8 karakter (SRS 6.1 a.1)
            'username' => fake()->unique()->bothify('user####'),
            // minimal 8 karakter berisi huruf, angka, dan karakter khusus (SRS 6.1 a.2)
            'password' => static::$password ??= Hash::make('Rahasia#123'),
            'role' => 'kasir',
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Akun dengan role admin.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'admin',
        ]);
    }

    /**
     * Akun dengan role kasir.
     */
    public function kasir(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'kasir',
        ]);
    }
}
