<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'organization_name' => fake()->company(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => 'requester',
            'phone_number' => fake()->numerify('01#-###-####'),
            'account_status' => 'VERIFIED',
            'remember_token' => Str::random(10),
        ];
    }

    public function requester(): static
    {
        return $this->state(fn () => ['role' => 'requester', 'account_status' => 'VERIFIED']);
    }

    public function provider(bool $verified = true): static
    {
        return $this->state(fn () => [
            'role' => 'provider',
            'account_status' => $verified ? 'VERIFIED' : 'PENDING',
        ]);
    }

    public function pendingProvider(): static
    {
        return $this->provider(verified: false);
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => 'admin', 'account_status' => 'VERIFIED']);
    }

    public function suspended(): static
    {
        return $this->state(fn () => ['account_status' => 'SUSPENDED']);
    }
}
