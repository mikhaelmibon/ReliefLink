<?php

namespace Tests\Feature;

use App\Models\AidRequest;
use App\Models\Category;
use App\Models\Commitment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Adversarial security probes against ReliefLink.
 * PASS means the attack was REPELLED, FAIL means a confirmed vulnerability.
 */
class SecurityAttackTest extends TestCase
{
    use RefreshDatabase;

    private function makeOpenRequest(?User $requester = null): AidRequest
    {
        $requester ??= User::factory()->requester()->create();
        $category = Category::create(['name' => 'Meals', 'is_active' => true]);

        return AidRequest::create([
            'requester_id' => $requester->user_id,
            'category_id' => $category->category_id,
            'title' => 'Test request',
            'quantity' => 10,
            'urgency_level' => 'high',
            'location' => 'Kampung Test',
            'request_status' => 'OPEN',
        ]);
    }

    // ---------- Authorization / IDOR ----------

    public function test_probe_idor_requester_editing_strangers_request(): void
    {
        $victim = User::factory()->requester()->create();
        $attacker = User::factory()->requester()->create();
        $request = $this->makeOpenRequest($victim);

        $this->actingAs($attacker)->patch("/requests/{$request->request_id}", [
            'title' => 'Hijacked',
            'category_id' => $request->category_id,
            'quantity' => 1,
            'urgency_level' => 'low',
            'location' => 'X',
        ])->assertForbidden();

        $this->actingAs($attacker)->patch("/requests/{$request->request_id}/withdraw")->assertForbidden();
        $this->actingAs($attacker)->patch("/requests/{$request->request_id}/received")->assertForbidden();
        $this->assertSame('Test request', $request->fresh()->title);
    }

    public function test_probe_idor_provider_updating_strangers_commitment(): void
    {
        $owner = User::factory()->provider()->create();
        $attacker = User::factory()->provider()->create();
        $request = $this->makeOpenRequest();
        $commitment = Commitment::create([
            'provider_id' => $owner->user_id,
            'request_id' => $request->request_id,
            'commitment_status' => 'PENDING',
            'committed_at' => now(),
        ]);

        $this->actingAs($attacker)->patch("/commitments/{$commitment->commitment_id}", ['status' => 'CANCELLED'])
            ->assertForbidden();
        $this->assertSame('PENDING', $commitment->fresh()->commitment_status);
    }

    public function test_probe_admin_actions_requires_admin_role(): void
    {
        $provider = User::factory()->provider()->create();
        $target = User::factory()->provider(false)->create();
        $request = $this->makeOpenRequest();

        $this->actingAs($provider)->patch("/admin/providers/{$target->user_id}", ['account_status' => 'VERIFIED'])
            ->assertForbidden();
        $this->assertSame('PENDING', $target->fresh()->account_status);

        $this->actingAs($provider)->delete("/admin/requests/{$request->request_id}")->assertForbidden();
        $this->assertSame('OPEN', $request->fresh()->request_status);
    }

    // ---------- Privilege escalation / mass assignment ----------

    public function test_probe_self_register_as_admin(): void
    {
        $this->post('/register', [
            'organization_name' => 'Evil',
            'email' => 'evil@example.com',
            'phone_number' => '012',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'evil@example.com']);
    }

    public function test_probe_injected_account_status_field(): void
    {
        $this->post('/register', [
            'organization_name' => 'Evil NGO',
            'email' => 'evil2@example.com',
            'phone_number' => '012',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'provider',
            'account_status' => 'VERIFIED',
        ]);

        $user = User::where('email', 'evil2@example.com')->first();
        $this->assertSame('PENDING', $user->account_status);
    }

    public function test_probe_profile_update_role_injection(): void
    {
        $user = User::factory()->requester()->create();

        $this->actingAs($user)->patch('/profile', [
            'organization_name' => 'X',
            'phone_number' => '012',
            'email' => $user->email,
            'role' => 'admin',
            'account_status' => 'VERIFIED',
        ]);

        $this->assertSame('requester', $user->fresh()->role);
    }

    // ---------- Input abuse ----------

    public function test_probe_stored_xss_in_request_title(): void
    {
        $user = User::factory()->requester()->create();
        $payload = '<script>alert(1)</script>';
        $category = Category::create(['name' => 'Meals', 'is_active' => true]);

        $this->actingAs($user)->post('/requests', [
            'title' => $payload,
            'category_id' => $category->category_id,
            'quantity' => 5,
            'urgency_level' => 'high',
            'location' => '<img src=x onerror=alert(1)>',
        ]);

        $response = $this->actingAs($user)->get('/requests');
        $this->assertStringNotContainsString('<script>alert', $response->getContent());
    }

    public function test_probe_sql_injection_in_location_filter(): void
    {
        $provider = User::factory()->provider()->create();

        $response = $this->actingAs($provider)->get('/browse?location='.urlencode("' OR '1'='1' UNION SELECT password FROM users--"));
        $response->assertOk();
        $this->assertStringNotContainsString('$2y$', $response->getContent());
    }

    public function test_probe_quantity_overflow(): void
    {
        $user = User::factory()->requester()->create();
        $category = Category::create(['name' => 'Meals', 'is_active' => true]);

        $response = $this->actingAs($user)->post('/requests', [
            'title' => 'Overflow test',
            'category_id' => $category->category_id,
            'quantity' => 99999999999, // exceeds Postgres int4 max (2,147,483,647)
            'urgency_level' => 'low',
            'location' => 'X',
        ]);

        // EXPECTED: validation error. A 500 means DB overflow reached the server.
        $response->assertSessionHasErrors('quantity');
    }

    public function test_probe_unicode_and_emoji_input(): void
    {
        $user = User::factory()->requester()->create();
        $category = Category::create(['name' => 'Meals', 'is_active' => true]);

        $this->actingAs($user)->post('/requests', [
            'title' => 'Bantuan untuk keluarga 🌊 إغاثة',
            'category_id' => $category->category_id,
            'quantity' => 5,
            'urgency_level' => 'high',
            'location' => 'Kampung Bahagia, Jalan ٱلْعَرَبِيَّة',
        ]);

        $this->assertDatabaseHas('aid_requests', ['title' => 'Bantuan untuk keluarga 🌊 إغاثة']);
    }

    // ---------- Rate limiting ----------

    public function test_probe_forgot_password_throttling(): void
    {
        $user = User::factory()->requester()->create();

        $statuses = [];
        for ($i = 0; $i < 10; $i++) {
            $statuses[] = $this->post('/forgot-password', ['email' => $user->email])->status();
        }

        // EXPECTED: at least one 429. All 302s = no throttle = email flood vector.
        $this->assertContains(429, $statuses, 'No rate limiting on password reset — email flood possible');
    }

    public function test_probe_registration_throttling(): void
    {
        $statuses = [];
        for ($i = 0; $i < 12; $i++) {
            // Mismatched confirmation on purpose: validation failure means no
            // session is created, so every attempt reaches the throttle the
            // same way a scripted bot's would.
            $statuses[] = $this->post('/register', [
                'organization_name' => "Bot{$i}",
                'email' => "bot{$i}@example.com",
                'phone_number' => '012',
                'password' => 'password123',
                'password_confirmation' => 'mismatched',
                'role' => 'requester',
            ])->status();
        }

        $this->assertContains(429, $statuses, 'No rate limiting on registration — mass account creation possible');
    }

    // ---------- Account lifecycle attacks ----------

    public function test_probe_suspended_provider_session_killed(): void
    {
        $provider = User::factory()->provider()->create();
        $this->actingAs($provider)->get('/browse')->assertOk();

        $provider->update(['account_status' => 'SUSPENDED']);

        $response = $this->actingAs($provider)->get('/browse');
        $this->assertNotSame(200, $response->status());
    }

    public function test_probe_commit_to_withdrawn_request(): void
    {
        $provider = User::factory()->provider()->create();
        $request = $this->makeOpenRequest();
        $request->update(['request_status' => 'WITHDRAWN']);

        $this->actingAs($provider)->post("/requests/{$request->request_id}/commit");
        $this->assertSame(0, Commitment::where('request_id', $request->request_id)->count());
    }

    public function test_probe_invalid_status_jump_rejected(): void
    {
        $provider = User::factory()->provider()->create();
        $request = $this->makeOpenRequest();
        $commitment = Commitment::create([
            'provider_id' => $provider->user_id,
            'request_id' => $request->request_id,
            'commitment_status' => 'PENDING',
            'committed_at' => now(),
        ]);
        $request->update(['request_status' => 'COMMITTED']);

        // PENDING -> DELIVERED skips IN_TRANSIT: invalid
        $this->actingAs($provider)->patch("/commitments/{$commitment->commitment_id}", ['status' => 'DELIVERED']);
        $this->assertSame('PENDING', $commitment->fresh()->commitment_status);
    }

    public function test_probe_case_variant_duplicate_email(): void
    {
        User::factory()->requester()->create(['email' => 'victim@example.com']);

        $this->post('/register', [
            'organization_name' => 'Impersonator',
            'email' => 'VICTIM@example.com',
            'phone_number' => '012',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'requester',
        ]);

        $count = User::whereRaw('lower(email) = ?', ['victim@example.com'])->count();
        $this->assertSame(1, $count, 'Case-variant duplicate email registered — account confusion possible');
    }

    // ---------- Moderation bypass / disclosure ----------

    public function test_probe_removed_request_reachable_by_direct_url(): void
    {
        $owner = User::factory()->requester()->create();
        $stranger = User::factory()->provider()->create();
        $request = $this->makeOpenRequest($owner);
        $request->update(['request_status' => 'REMOVED']);

        // strangers must not bypass moderation via a shared bookmark
        $this->actingAs($stranger)->get("/requests/{$request->request_id}")->assertNotFound();

        // owner and admin retain visibility for transparency
        $admin = User::factory()->admin()->create();
        $this->actingAs($owner)->get("/requests/{$request->request_id}")->assertOk();
        $this->actingAs($admin)->get("/requests/{$request->request_id}")->assertOk();
    }

    public function test_probe_security_headers_present(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_probe_uppercase_email_still_logs_in(): void
    {
        // normalization must not break users who type their email in caps
        $user = User::factory()->requester()->create(['email' => 'caseuser@example.com']);

        $this->post('/login', [
            'email' => 'CaseUser@EXAMPLE.com',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
    }
}
