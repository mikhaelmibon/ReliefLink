<?php

namespace Tests\Feature;

use App\Models\AidRequest;
use App\Models\Commitment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TC07 — Commitment status flow (proposal Table 14).
 * Updates through PENDING → IN_TRANSIT → DELIVERED record a timestamp
 * each; cancelling a commitment releases the request back to OPEN.
 */
class Tc07CommitmentStatusFlowTest extends TestCase
{
    use RefreshDatabase;

    private function committedSetup(): array
    {
        $provider = User::factory()->provider()->create();
        $aidRequest = AidRequest::factory()->create();
        $this->actingAs($provider)->post("/requests/{$aidRequest->request_id}/commit");
        $commitment = Commitment::firstWhere('request_id', $aidRequest->request_id);

        return [$provider, $aidRequest, $commitment];
    }

    public function test_full_status_flow_records_each_timestamp(): void
    {
        [$provider, , $commitment] = $this->committedSetup();

        $this->actingAs($provider)->patch("/commitments/{$commitment->commitment_id}", ['status' => 'IN_TRANSIT']);
        $commitment->refresh();
        $this->assertSame('IN_TRANSIT', $commitment->commitment_status);
        $this->assertNotNull($commitment->in_transit_at);
        $this->assertNull($commitment->delivered_at);

        $this->actingAs($provider)->patch("/commitments/{$commitment->commitment_id}", ['status' => 'DELIVERED']);
        $commitment->refresh();
        $this->assertSame('DELIVERED', $commitment->commitment_status);
        $this->assertNotNull($commitment->delivered_at);
    }

    public function test_cancelled_commitment_releases_request_to_open(): void
    {
        [$provider, $aidRequest, $commitment] = $this->committedSetup();
        $this->assertSame('COMMITTED', $aidRequest->refresh()->request_status);

        $this->actingAs($provider)->patch("/commitments/{$commitment->commitment_id}", ['status' => 'CANCELLED']);

        $commitment->refresh();
        $this->assertSame('CANCELLED', $commitment->commitment_status);
        $this->assertNotNull($commitment->cancelled_at);
        $this->assertSame('OPEN', $aidRequest->refresh()->request_status);
    }

    public function test_provider_cannot_update_another_providers_commitment(): void
    {
        [, , $commitment] = $this->committedSetup();
        $stranger = User::factory()->provider()->create();

        $response = $this->actingAs($stranger)->patch("/commitments/{$commitment->commitment_id}", ['status' => 'IN_TRANSIT']);

        $response->assertForbidden();
        $this->assertSame('PENDING', $commitment->refresh()->commitment_status);
    }

    public function test_invalid_status_jump_is_rejected_over_http(): void
    {
        [$provider, , $commitment] = $this->committedSetup();

        // PENDING → DELIVERED skips IN_TRANSIT.
        $this->actingAs($provider)->patch("/commitments/{$commitment->commitment_id}", ['status' => 'DELIVERED']);

        $commitment->refresh();
        $this->assertSame('PENDING', $commitment->commitment_status);
        $this->assertNull($commitment->delivered_at);
    }

    public function test_delivered_commitment_cannot_be_cancelled(): void
    {
        [$provider, , $commitment] = $this->committedSetup();

        $this->actingAs($provider)->patch("/commitments/{$commitment->commitment_id}", ['status' => 'IN_TRANSIT']);
        $this->actingAs($provider)->patch("/commitments/{$commitment->commitment_id}", ['status' => 'DELIVERED']);
        $this->actingAs($provider)->patch("/commitments/{$commitment->commitment_id}", ['status' => 'CANCELLED']);

        $this->assertSame('DELIVERED', $commitment->refresh()->commitment_status);
    }

    public function test_invalid_status_value_is_rejected_by_validation(): void
    {
        [$provider, , $commitment] = $this->committedSetup();

        $response = $this->actingAs($provider)->patch("/commitments/{$commitment->commitment_id}", ['status' => 'PENDING']);

        $response->assertSessionHasErrors('status');
    }
}
