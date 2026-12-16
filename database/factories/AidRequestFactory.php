<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AidRequest>
 */
class AidRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'requester_id' => User::factory()->requester(),
            'category_id' => Category::factory(),
            'title' => fake()->sentence(4),
            'quantity' => fake()->numberBetween(1, 100),
            'urgency_level' => fake()->randomElement(['low', 'medium', 'high', 'critical']),
            'location' => fake()->city() . ', ' . fake()->state(),
            'request_status' => 'OPEN',
        ];
    }
}
