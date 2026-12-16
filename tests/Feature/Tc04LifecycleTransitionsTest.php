<?php

namespace Tests\Feature;

use App\Models\AidRequest;
use App\Models\Commitment;
use App\Models\User;
use App\Services\StatusTransitionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * TC04 — Lifecycle transitions (proposal Table 14).
 * Walk a request through OPEN → COMMITTED → FULFILLED using the
 * real HTTP endpoints; invalid jumps must be rejected.
 */
class Tc04LifecycleTransitionsTest extends TestCase
{
    use RefreshDatabase;

    private function walkToFulfilled(): array
    {
        $requester = User::factory()->requester()->create();
        $provider = User::factory()->provider()->create();
        $aidRequest = AidRequest::factory()->create(['requester_id' => $requester->user_id]);

        // OPEN → COMMITTED
        $this->actingAs($provider)->post("/requests/{$aidRequest->request_id}/commit");
        $aidRequest->refresh();
        $this->assertSame('COMMITTED', $aidRequest->request_status);

        // Commitment PENDING → IN_TRANSIT → DELIVERED
        $commitment = Commitment::firstWhere('request_id', $aidRequest->request_id);
        $this->actingAs($provider)->patch("/commitments/{$commitment->commitment_id}", ['status' => 'IN_TRANSIT']);
        $this->actingAs($provider)->patch("/commitments/{$commitment->commitment_id}", ['status' => 'DELIVERED']);

        // COMMITTED → FULFILLED
        $this->actingAs($requester)->patch("/requests/{$aidRequest->request_id}/received");
        $aidRequest->refresh();

        return [$requester, $provider, $aidRequest, $commitment->refresh()];
    }

    public function test_full_lifecycle_open_to_committed_to_fulfilled(): void
    {
        [, , $aidRequest, $commitment] = $this->walkToFulfilled();

        $this->assertSame('FULFILLED', $aidRequest->request_status);
        $this->assertSame('DELIVERED', $commitment->commitment_status);
        $this->assertNotNull($commitment->committed_at);
        $this->assertNotNull($commitment->in_transit_at);
        $this->assertNotNull($commitment->delivered_at);
    }

    public function test_open_request_cannot_jump_directly_to_fulfilled(): void
    {
        $requester = User::factory()->requester()->create();
        $aidRequest = AidRequest::factory()->create(['requester_id' => $requester->user_id]);

        $response = $this->actingAs($requester)->patch("/requests/{$aidRequest->request_id}/received");

        $this->assertSame('OPEN', $aidRequest->refresh()->request_status);
    }

    public function test_requester_cannot_mark_received_before_delivery(): void
    {
        $requester = User::factory()->requester()->create();
        $provider = User::factory()->provider()->create();
        $aidRequest = AidRequest::factory()->create(['requester_id' => $requester->user_id]);

        $this->actingAs($provider)->post("/requests/{$aidRequest->request_id}/commit");

        // Committed but the provider has not even started transport.
        $this->actingAs($requester)->patch("/requests/{$aidRequest->request_id}/received");

        $this->assertSame('COMMITTED', $aidRequest->refresh()->request_status);
    }

    public function test_service_rejects_invalid_commitment_transitions(): void
    {
        $service = app(StatusTransitionService::class);
        $commitment = Commitment::factory()->create(['commitment_status' => 'DELIVERED']);

        // DELIVERED is terminal — nothing may follow it.
        $this->expectException(InvalidArgumentException::class);
        $service->updateCommitmentStatus($commitment, 'CANCELLED');
    }

    public function test_service_rejects_skipping_in_transit(): void
    {
        $service = app(StatusTransitionService::class);
        $commitment = Commitment::factory()->create(['commitment_status' => 'PENDING']);

        // PENDING → DELIVERED skips the IN_TRANSIT step.
        $this->expectException(InvalidArgumentException::class);
        $service->updateCommitmentStatus($commitment, 'DELIVERED');
    }
}
