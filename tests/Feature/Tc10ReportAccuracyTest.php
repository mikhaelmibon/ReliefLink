<?php

namespace Tests\Feature;

use App\Models\AidRequest;
use App\Models\Category;
use App\Models\Commitment;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TC10 — Report accuracy (proposal Table 14).
 * Report figures (requests by status/category, fulfilment rate)
 * are compared against the exact records seeded in the database.
 */
class Tc10ReportAccuracyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Seed a precisely known dataset:
     *   food:      2 OPEN, 1 FULFILLED
     *   medicine:  1 COMMITTED, 1 WITHDRAWN
     *   hygiene:   1 FULFILLED
     *   (+1 REMOVED which must not enter the totals)
     * Total legitimate = 6, fulfilled = 2, rate = 33.3%
     */
    private function seedKnownDataset(): void
    {
        $food = Category::factory()->create(['name' => 'food']);
        $medicine = Category::factory()->create(['name' => 'medicine']);
        $hygiene = Category::factory()->create(['name' => 'hygiene']);

        AidRequest::factory()->count(2)->create(['category_id' => $food->category_id, 'request_status' => 'OPEN']);
        AidRequest::factory()->create(['category_id' => $food->category_id, 'request_status' => 'FULFILLED']);
        AidRequest::factory()->create(['category_id' => $medicine->category_id, 'request_status' => 'COMMITTED']);
        AidRequest::factory()->create(['category_id' => $medicine->category_id, 'request_status' => 'WITHDRAWN']);
        AidRequest::factory()->create(['category_id' => $hygiene->category_id, 'request_status' => 'FULFILLED']);
        AidRequest::factory()->create(['category_id' => $food->category_id, 'request_status' => 'REMOVED']);
    }

    public function test_system_wide_report_matches_database_exactly(): void
    {
        $this->seedKnownDataset();
        $report = app(ReportService::class)->systemWide();

        $this->assertSame(2, $report['by_status']['OPEN'] ?? 0);
        $this->assertSame(1, $report['by_status']['COMMITTED'] ?? 0);
        $this->assertSame(2, $report['by_status']['FULFILLED'] ?? 0);
        $this->assertSame(1, $report['by_status']['WITHDRAWN'] ?? 0);
        $this->assertSame(1, $report['by_status']['REMOVED'] ?? 0);

        $this->assertSame(3, $report['by_category']['food'] ?? 0);
        $this->assertSame(2, $report['by_category']['medicine'] ?? 0);
        $this->assertSame(1, $report['by_category']['hygiene'] ?? 0);

        $this->assertSame(6, $report['total']);
        $this->assertSame(2, $report['fulfilled']);
        $this->assertSame(33.3, $report['fulfilment_rate']);
    }

    public function test_requester_report_scopes_to_own_requests_only(): void
    {
        $this->seedKnownDataset();
        $mine = User::factory()->requester()->create();
        $stranger = User::factory()->requester()->create();
        AidRequest::factory()->count(2)->create(['requester_id' => $mine->user_id, 'request_status' => 'OPEN']);
        AidRequest::factory()->count(4)->create(['requester_id' => $stranger->user_id, 'request_status' => 'OPEN']);

        $report = app(ReportService::class)->forRequester($mine->user_id);

        $this->assertSame(2, $report['total']);
        $this->assertSame(2, $report['by_status']['OPEN'] ?? 0);
    }

    public function test_provider_report_scopes_to_own_commitments_only(): void
    {
        $provider = User::factory()->provider()->create();
        $otherProvider = User::factory()->provider()->create();
        $mine = AidRequest::factory()->create();
        $theirs = AidRequest::factory()->create();

        Commitment::factory()->create(['provider_id' => $provider->user_id, 'request_id' => $mine->request_id]);
        Commitment::factory()->create(['provider_id' => $otherProvider->user_id, 'request_id' => $theirs->request_id]);

        $report = app(ReportService::class)->forProvider($provider->user_id);

        $this->assertSame(1, $report['total']);
    }

    public function test_report_page_renders_figures_for_admin(): void
    {
        $this->seedKnownDataset();
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/reports');

        $response->assertOk();
        $response->assertSee('33.3%');
        $response->assertSee('Requests by status');
        $response->assertSee('Requests by category');
    }

    public function test_empty_database_reports_zero_rate(): void
    {
        $report = app(ReportService::class)->systemWide();

        $this->assertSame(0, $report['total']);
        $this->assertSame(0.0, $report['fulfilment_rate']);
    }
}
