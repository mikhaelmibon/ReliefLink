<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TC02 — Role visibility (proposal Table 14).
 * Each role tested against in-scope and out-of-scope URLs,
 * including direct-URL attempts. All unauthorized access must
 * be denied server-side with 403.
 */
class Tc02RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_requester_can_access_own_scope(): void
    {
        $requester = User::factory()->requester()->create();

        foreach (['/requests', '/requests/create', '/reports', '/profile'] as $path) {
            $response = $this->actingAs($requester)->get($path);
            $response->assertOk();
        }
    }

    public function test_requester_is_denied_provider_and_admin_urls(): void
    {
        $requester = User::factory()->requester()->create();

        foreach (['/browse', '/commitments', '/admin', '/admin/categories'] as $path) {
            $response = $this->actingAs($requester)->get($path);
            $response->assertForbidden();
        }
    }

    public function test_provider_can_access_own_scope(): void
    {
        $provider = User::factory()->provider()->create();

        foreach (['/browse', '/commitments', '/reports', '/profile'] as $path) {
            $response = $this->actingAs($provider)->get($path);
            $response->assertOk();
        }
    }

    public function test_provider_is_denied_requester_and_admin_urls(): void
    {
        $provider = User::factory()->provider()->create();

        foreach (['/requests', '/requests/create', '/admin', '/admin/categories'] as $path) {
            $response = $this->actingAs($provider)->get($path);
            $response->assertForbidden();
        }
    }

    public function test_admin_can_access_own_scope(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (['/admin', '/admin/categories', '/reports', '/profile'] as $path) {
            $response = $this->actingAs($admin)->get($path);
            $response->assertOk();
        }
    }

    public function test_admin_is_denied_requester_and_provider_urls(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (['/requests', '/requests/create', '/browse', '/commitments'] as $path) {
            $response = $this->actingAs($admin)->get($path);
            $response->assertForbidden();
        }
    }
}
