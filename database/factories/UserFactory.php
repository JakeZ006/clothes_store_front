<?php

namespace Database\Factories;

use App\Enums\UserRole;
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
     * The password every factory user has, hashed once.
     */
    protected static ?string $password;

    /**
     * Define the model's default state: a customer whose password is "password".
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Customer,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * A picker, who can use the picking pages.
     */
    public function picker(): static
    {
        return $this->state(fn () => ['role' => UserRole::Picker]);
    }

    /**
     * An admin, who can use every admin page.
     */
    public function admin(): static
    {
        return $this->state(fn () => ['role' => UserRole::Admin]);
    }
}
