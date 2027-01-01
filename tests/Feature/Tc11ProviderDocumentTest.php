<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * TC11 — Provider verification document.
 * Providers can upload supporting evidence at registration; the file is
 * stored privately and only the administrator can download it.
 */
class Tc11ProviderDocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_provider_registration_stores_document_privately(): void
    {
        Storage::fake('local');

        $file = UploadedFile::fake()->create('ssm-certificate.pdf', 200, 'application/pdf');

        $this->post('/register', [
            'organization_name' => 'Mercy Relief',
            'email' => 'mercy@example.com',
            'phone_number' => '0123456789',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'provider',
            'verification_document' => $file,
        ]);

        $user = User::where('email', 'mercy@example.com')->first();

        $this->assertNotNull($user->verification_document);
        Storage::disk('local')->assertExists($user->verification_document);
    }

    public function test_registration_without_document_still_works(): void
    {
        $this->post('/register', [
            'organization_name' => 'No Doc NGO',
            'email' => 'nodoc@example.com',
            'phone_number' => '0123456789',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'provider',
        ])->assertRedirect();

        $this->assertNull(User::where('email', 'nodoc@example.com')->first()->verification_document);
    }

    public function test_document_must_be_valid_type_and_size(): void
    {
        Storage::fake('local');

        $exe = UploadedFile::fake()->create('malware.exe', 100, 'application/octet-stream');

        $this->post('/register', [
            'organization_name' => 'Shady Org',
            'email' => 'shady@example.com',
            'phone_number' => '0123456789',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'provider',
            'verification_document' => $exe,
        ])->assertSessionHasErrors('verification_document');

        $this->assertDatabaseMissing('users', ['email' => 'shady@example.com']);
    }

    public function test_admin_can_download_document(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();
        $provider = User::factory()->provider()->create([
            'verification_document' => 'verification-documents/test.pdf',
        ]);
        Storage::disk('local')->put('verification-documents/test.pdf', 'fake-pdf-content');

        $response = $this->actingAs($admin)->get(route('admin.providers.document', $provider));

        $response->assertOk();
        $this->assertSame('fake-pdf-content', $response->streamedContent());
    }

    public function test_non_admin_cannot_download_document(): void
    {
        Storage::fake('local');
        $requester = User::factory()->requester()->create();
        $provider = User::factory()->provider()->create([
            'verification_document' => 'verification-documents/test.pdf',
        ]);
        Storage::disk('local')->put('verification-documents/test.pdf', 'fake-pdf-content');

        $this->actingAs($requester)
            ->get(route('admin.providers.document', $provider))
            ->assertForbidden();

        // Even the owning provider cannot use the admin download route —
        // verification evidence is for the administrator's eyes only.
        $this->actingAs($provider)
            ->get(route('admin.providers.document', $provider))
            ->assertForbidden();
    }

    public function test_missing_document_returns_404(): void
    {
        $admin = User::factory()->admin()->create();
        $provider = User::factory()->provider()->create(['verification_document' => null]);

        $this->actingAs($admin)
            ->get(route('admin.providers.document', $provider))
            ->assertNotFound();
    }
}
