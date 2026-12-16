<?php

namespace Tests\Feature;

use App\Models\AidRequest;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TC08 — Admin moderation (proposal Table 14).
 * Removed requests must no longer appear in provider browsing
 * or in open-needs report figures.
 */
class Tc08AdminModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_removes_request_and_it_becomes_removed(): void
    {
        $admin = User::factory()->admin()->create();
        $aidRequest = AidRequest::factory()->create();

        $response = $this->actingAs($admin)->delete("/admin/requests/{$aidRequest->request_id}");

        $this->assertSame('REMOVED', $aidRequest->refresh()->request_status);
    }

    public function test_removed_request_disappears_from_provider_browsing(): void
    {
        $admin = User::factory()->admin()->create();
        $provider = User::factory()->provider()->create();
        $aidRequest = AidRequest::factory()->create();

        // Visible before moderation.
        $before = $this->actingAs($provider)->get('/browse');
        $before->assertSee($aidRequest->title);

        $this->actingAs($admin)->delete("/admin/requests/{$aidRequest->request_id}");

        // Gone afterwards.
        $after = $this->actingAs($provider)->get('/browse');
        $after->assertDontSee($aidRequest->title);
    }

    public function test_removed_request_is_excluded_from_report_figures(): void
    {
        $admin = User::factory()->admin()->create();
        $aidRequest = AidRequest::factory()->create();
        $reports = app(ReportService::class);

        $beforeTotal = $reports->systemWide()['total'];

        $this->actingAs($admin)->delete("/admin/requests/{$aidRequest->request_id}");

        $after = $reports->systemWide();
        $this->assertSame($beforeTotal - 1, $after['total']);
        // The removal is still auditable in the status breakdown.
        $this->assertSame(1, $after['by_status']['REMOVED'] ?? 0);
    }

    public function test_non_admin_cannot_remove_requests(): void
    {
        $requester = User::factory()->requester()->create();
        $provider = User::factory()->provider()->create();
        $aidRequest = AidRequest::factory()->create();

        $this->actingAs($requester)->delete("/admin/requests/{$aidRequest->request_id}")->assertForbidden();
        $this->actingAs($provider)->delete("/admin/requests/{$aidRequest->request_id}")->assertForbidden();

        $this->assertSame('OPEN', $aidRequest->refresh()->request_status);
    }
}
