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
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Reguler,
            'reward_points' => 0,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Give the buyer a spendable reward-point balance.
     */
    public function withRewardPoints(int $points): static
    {
        return $this->state(fn (array $attributes): array => [
            'reward_points' => $points,
        ]);
    }

    /**
     * Indicate that the user is a marketing referrer.
     */
    public function marketing(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Marketing,
        ]);
    }

    /**
     * Indicate that the user is a membership account.
     */
    public function membership(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Membership,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
