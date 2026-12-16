<?php

namespace Database\Factories;

use App\Models\AidRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Commitment>
 */
class CommitmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'provider_id' => User::factory()->provider(),
            'request_id' => AidRequest::factory(),
            'commitment_status' => 'PENDING',
            'committed_at' => now(),
        ];
    }
}
