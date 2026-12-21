<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'name' => fake()->name(),
            'password_hash' => static::$password ??= Hash::make('password'),
            'locale' => 'bn',
            'avatar_url' => null,
            'is_active' => true,
            'last_login_at' => null,
        ];
    }
}
