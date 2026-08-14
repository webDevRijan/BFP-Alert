<?php

namespace Database\Factories;

use App\Support\Roles;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** @extends Factory<\App\Models\User> */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => Roles::CITIZEN,
            'phone' => fake()->phoneNumber(),
            'address' => fake()->address(),
            'department' => null,
            'position' => null,
            'station_id' => null,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function citizen(): static
    {
        return $this->state(fn () => ['role' => Roles::CITIZEN]);
    }

    public function bfpPersonnel(): static
    {
        return $this->state(fn () => [
            'role' => Roles::BFP_PERSONNEL,
            'department' => 'Operations',
            'position' => 'Fire Officer',
        ]);
    }

    public function bfpAdministrator(): static
    {
        return $this->state(fn () => [
            'role' => Roles::BFP_ADMINISTRATOR,
            'department' => 'Administration',
            'position' => 'BFP Administrator',
        ]);
    }

    public function systemAdministrator(): static
    {
        return $this->state(fn () => [
            'role' => Roles::SYSTEM_ADMINISTRATOR,
            'department' => 'Information Technology',
            'position' => 'System Administrator',
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }
}
