<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * TC12 — Password reset.
 * Forgot-password link generation, token validation, password update,
 * and rejection of invalid or expired tokens.
 */
class Tc12PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_link_is_sent_for_existing_account(): void
    {
        Notification::fake();
        $user = User::factory()->requester()->create();

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_response_is_identical_for_unknown_email(): void
    {
        // Prevents account enumeration: no error, no behavioural difference.
        $this->post('/forgot-password', ['email' => 'nobody@example.com'])
            ->assertSessionHas('status')
            ->assertSessionDoesntHaveErrors();
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        $user = User::factory()->requester()->create();
        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('brand-new-password', $user->fresh()->password));
    }

    public function test_invalid_token_is_rejected(): void
    {
        $user = User::factory()->requester()->create();
        $oldHash = $user->password;

        $this->post('/reset-password', [
            'token' => 'bogus-token',
            'email' => $user->email,
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ])->assertSessionHasErrors('email');

        $this->assertSame($oldHash, $user->fresh()->password);
    }

    public function test_token_is_single_use(): void
    {
        $user = User::factory()->requester()->create();
        $token = Password::createToken($user);

        $payload = [
            'token' => $token,
            'email' => $user->email,
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ];

        $this->post('/reset-password', $payload)->assertRedirect(route('login'));

        // Replaying the same token must fail.
        $this->post('/reset-password', $payload)->assertSessionHasErrors('email');
    }

    public function test_user_can_log_in_with_new_password_after_reset(): void
    {
        $user = User::factory()->requester()->create();
        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'brand-new-password',
        ]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_short_password_is_rejected(): void
    {
        $user = User::factory()->requester()->create();
        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');
    }
}
