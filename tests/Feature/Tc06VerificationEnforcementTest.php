<?php

namespace Tests\Feature;

use App\Models\AidRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TC06 — Verification enforcement (proposal Table 14).
 * A PENDING provider attempts to commit and is blocked; after the
 * administrator verifies the account, the same attempt succeeds.
 */
class Tc06VerificationEnforcementTest extends TestCase
{
    use RefreshDatabase;

    public function test_pending_provider_is_blocked_from_committing(): void
    {
        $pendingProvider = User::factory()->pendingProvider()->create();
        $aidRequest = AidRequest::factory()->create();

        $response = $this->actingAs($pendingProvider)->post("/requests/{$aidRequest->request_id}/commit");

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('commitments', 0);
        $this->assertSame('OPEN', $aidRequest->refresh()->request_status);
    }

    public function test_provider_can_commit_after_admin_verifies_account(): void
    {
        $admin = User::factory()->admin()->create();
        $pendingProvider = User::factory()->pendingProvider()->create();
        $aidRequest = AidRequest::factory()->create();

        // Blocked while PENDING.
        $this->actingAs($pendingProvider)->post("/requests/{$aidRequest->request_id}/commit");
        $this->assertDatabaseCount('commitments', 0);

        // Admin verifies the account (FR9).
        $this->actingAs($admin)->patch("/admin/providers/{$pendingProvider->user_id}", [
            'account_status' => 'VERIFIED',
        ]);
        $this->assertSame('VERIFIED', $pendingProvider->refresh()->account_status);

        // The same commit attempt now succeeds.
        $this->actingAs($pendingProvider->refresh())->post("/requests/{$aidRequest->request_id}/commit");
        $this->assertDatabaseCount('commitments', 1);
    }

    public function test_non_admin_cannot_verify_providers(): void
    {
        $requester = User::factory()->requester()->create();
        $pendingProvider = User::factory()->pendingProvider()->create();

        $response = $this->actingAs($requester)->patch("/admin/providers/{$pendingProvider->user_id}", [
            'account_status' => 'VERIFIED',
        ]);

        $response->assertForbidden();
        $this->assertSame('PENDING', $pendingProvider->refresh()->account_status);
    }

    public function test_suspended_provider_is_blocked_from_committing(): void
    {
        $provider = User::factory()->provider()->create();
        $aidRequest = AidRequest::factory()->create();

        // Admin suspends the account after it was verified.
        $provider->update(['account_status' => 'SUSPENDED']);

        // Suspended users are forced out of their session entirely (TC01),
        // so even a direct attempt hits the login wall first.
        $response = $this->actingAs($provider)->post("/requests/{$aidRequest->request_id}/commit");

        $this->assertDatabaseCount('commitments', 0);
    }

    public function test_registering_provider_starts_as_pending(): void
    {
        $response = $this->post('/register', [
            'organization_name' => 'New Relief Org',
            'email' => 'neworg@example.test',
            'phone_number' => '012-3456789',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'provider',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'neworg@example.test',
            'role' => 'provider',
            'account_status' => 'PENDING',
        ]);
    }

    public function test_registering_requester_is_immediately_verified(): void
    {
        $this->post('/register', [
            'organization_name' => 'Affected Household',
            'email' => 'household@example.test',
            'phone_number' => '012-3456789',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'requester',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'household@example.test',
            'role' => 'requester',
            'account_status' => 'VERIFIED',
        ]);
    }
}
