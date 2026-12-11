<?php

namespace Database\Factories;

use App\Enums\FineStatus;
use App\Models\Fine;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Fine>
 */
class FineFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'amount' => fake()->randomFloat(2, 5, 100),
            'days_late' => fake()->numberBetween(1, 10),
            'status' => FineStatus::Unpaid,
            'assessed_at' => now(),
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => FineStatus::Paid,
            'paid_at' => now(),
        ]);
    }
}
