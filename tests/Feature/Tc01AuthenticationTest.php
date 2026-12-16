<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TC01 — Authentication (proposal Table 14).
 * Valid and invalid login, logout, suspended-account login,
 * and access to protected pages without a session.
 */
class Tc01AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_credentials_create_authenticated_session(): void
    {
        $user = User::factory()->requester()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_credentials_do_not_create_session(): void
    {
        $user = User::factory()->requester()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_logout_ends_the_session(): void
    {
        $user = User::factory()->requester()->create();

        $this->actingAs($user)->post('/logout');

        $this->assertGuest();
    }

    public function test_suspended_account_cannot_log_in(): void
    {
        $user = User::factory()->requester()->suspended()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_suspended_user_is_forced_out_mid_session(): void
    {
        $user = User::factory()->requester()->create();

        // Simulate an admin suspending the account while the session is live.
        $this->actingAs($user);
        $user->update(['account_status' => 'SUSPENDED']);

        $response = $this->get('/requests');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_unauthenticated_access_redirects_to_login(): void
    {
        foreach (['/requests', '/browse', '/commitments', '/admin', '/profile', '/reports'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }
}
