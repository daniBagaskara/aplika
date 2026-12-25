<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'school_id' => null,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::SchoolAdmin,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function superAdmin(): static
    {
        return $this->state(fn () => [
            'school_id' => null,
            'role' => UserRole::SuperAdmin,
            'is_active' => true,
        ]);
    }

    public function forSchool(School $school, UserRole $role = UserRole::SchoolAdmin): static
    {
        return $this->state(fn () => [
            'school_id' => $school->id,
            'role' => $role,
            'is_active' => true,
        ]);
    }
}
