<?php

namespace Tests\Feature;

use App\Models\AidRequest;
use App\Models\Commitment;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TC05 — Commitment creation (proposal Table 14).
 * A verified provider commits to an open request; a second active
 * commitment on the same request must be rejected — both at the
 * application level and at the database level.
 */
class Tc05CommitmentCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_provider_commits_and_request_becomes_committed(): void
    {
        $provider = User::factory()->provider()->create();
        $aidRequest = AidRequest::factory()->create();

        $response = $this->actingAs($provider)->post("/requests/{$aidRequest->request_id}/commit");

        $response->assertRedirect(route('commitments.index'));
        $this->assertDatabaseHas('commitments', [
            'provider_id' => $provider->user_id,
            'request_id' => $aidRequest->request_id,
            'commitment_status' => 'PENDING',
        ]);
        $this->assertSame('COMMITTED', $aidRequest->refresh()->request_status);
    }

    public function test_second_provider_cannot_commit_to_same_request(): void
    {
        $first = User::factory()->provider()->create();
        $second = User::factory()->provider()->create();
        $aidRequest = AidRequest::factory()->create();

        $this->actingAs($first)->post("/requests/{$aidRequest->request_id}/commit");
        $this->actingAs($second)->post("/requests/{$aidRequest->request_id}/commit");

        // Only the first commitment exists; the request stays singly committed.
        $this->assertDatabaseCount('commitments', 1);
        $this->assertDatabaseHas('commitments', ['provider_id' => $first->user_id]);
    }

    public function test_database_rejects_duplicate_active_commitment_directly(): void
    {
        // Objective 2 backstop: even bypassing the controllers entirely,
        // the partial unique index blocks a second active commitment.
        $first = User::factory()->provider()->create();
        $second = User::factory()->provider()->create();
        $aidRequest = AidRequest::factory()->create();

        Commitment::factory()->create([
            'provider_id' => $first->user_id,
            'request_id' => $aidRequest->request_id,
        ]);

        $this->expectException(QueryException::class);
        Commitment::factory()->create([
            'provider_id' => $second->user_id,
            'request_id' => $aidRequest->request_id,
        ]);
    }

    public function test_cancelled_commitment_allows_a_new_commitment(): void
    {
        // The index must only block ACTIVE commitments: once the first
        // provider cancels, another provider may step in.
        $first = User::factory()->provider()->create();
        $second = User::factory()->provider()->create();
        $aidRequest = AidRequest::factory()->create();

        Commitment::factory()->create([
            'provider_id' => $first->user_id,
            'request_id' => $aidRequest->request_id,
            'commitment_status' => 'CANCELLED',
            'cancelled_at' => now(),
        ]);

        $commitment = Commitment::factory()->create([
            'provider_id' => $second->user_id,
            'request_id' => $aidRequest->request_id,
        ]);

        $this->assertNotNull($commitment->commitment_id);
        $this->assertDatabaseCount('commitments', 2);
    }

    public function test_commit_requires_open_request(): void
    {
        $provider = User::factory()->provider()->create();
        $aidRequest = AidRequest::factory()->create(['request_status' => 'WITHDRAWN']);

        $this->actingAs($provider)->post("/requests/{$aidRequest->request_id}/commit");

        $this->assertDatabaseCount('commitments', 0);
    }
}
