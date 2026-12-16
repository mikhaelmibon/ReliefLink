<?php

namespace Tests\Feature;

use App\Models\AidRequest;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TC03 — Request CRUD (proposal Table 14).
 * Create, edit and cancel own request; attempts on another
 * user's request must be denied.
 */
class Tc03RequestCrudTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(Category $category): array
    {
        return [
            'title' => 'Drinking water for ten families',
            'category_id' => $category->category_id,
            'quantity' => 10,
            'urgency_level' => 'high',
            'location' => 'Kampung Test, Kelantan',
        ];
    }

    public function test_requester_creates_request_and_it_is_persisted_open(): void
    {
        $requester = User::factory()->requester()->create();
        $category = Category::factory()->create();

        $response = $this->actingAs($requester)->post('/requests', $this->validPayload($category));

        $request = AidRequest::first();
        $response->assertRedirect(route('requests.show', $request));
        $this->assertDatabaseHas('aid_requests', [
            'requester_id' => $requester->user_id,
            'title' => 'Drinking water for ten families',
            'request_status' => 'OPEN',
        ]);
    }

    public function test_create_rejects_missing_required_fields(): void
    {
        $requester = User::factory()->requester()->create();

        $response = $this->actingAs($requester)->post('/requests', []);

        $response->assertSessionHasErrors(['title', 'category_id', 'quantity', 'urgency_level', 'location']);
        $this->assertDatabaseCount('aid_requests', 0);
    }

    public function test_requester_edits_own_open_request(): void
    {
        $requester = User::factory()->requester()->create();
        $category = Category::factory()->create();
        $aidRequest = AidRequest::factory()->create([
            'requester_id' => $requester->user_id,
            'category_id' => $category->category_id,
        ]);

        $this->actingAs($requester)->patch("/requests/{$aidRequest->request_id}", [
            ...$this->validPayload($category),
            'title' => 'Updated title',
            'quantity' => 25,
        ]);

        $this->assertDatabaseHas('aid_requests', [
            'request_id' => $aidRequest->request_id,
            'title' => 'Updated title',
            'quantity' => 25,
        ]);
    }

    public function test_requester_cannot_edit_another_users_request(): void
    {
        $owner = User::factory()->requester()->create();
        $stranger = User::factory()->requester()->create();
        $aidRequest = AidRequest::factory()->create(['requester_id' => $owner->user_id]);
        $originalTitle = $aidRequest->title;

        $response = $this->actingAs($stranger)->patch("/requests/{$aidRequest->request_id}", [
            'title' => 'Hijacked',
            'category_id' => $aidRequest->category_id,
            'quantity' => 1,
            'urgency_level' => 'low',
            'location' => 'somewhere',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseHas('aid_requests', [
            'request_id' => $aidRequest->request_id,
            'title' => $originalTitle,
        ]);
    }

    public function test_requester_cannot_open_edit_form_for_another_users_request(): void
    {
        $owner = User::factory()->requester()->create();
        $stranger = User::factory()->requester()->create();
        $aidRequest = AidRequest::factory()->create(['requester_id' => $owner->user_id]);

        $this->actingAs($stranger)->get("/requests/{$aidRequest->request_id}/edit")
            ->assertForbidden();
    }

    public function test_requester_withdraws_own_open_request(): void
    {
        $requester = User::factory()->requester()->create();
        $aidRequest = AidRequest::factory()->create(['requester_id' => $requester->user_id]);

        $this->actingAs($requester)->patch("/requests/{$aidRequest->request_id}/withdraw");

        $this->assertDatabaseHas('aid_requests', [
            'request_id' => $aidRequest->request_id,
            'request_status' => 'WITHDRAWN',
        ]);
    }

    public function test_edit_is_rejected_once_request_is_no_longer_open(): void
    {
        $requester = User::factory()->requester()->create();
        $aidRequest = AidRequest::factory()->create([
            'requester_id' => $requester->user_id,
            'request_status' => 'COMMITTED',
        ]);

        $response = $this->actingAs($requester)->patch("/requests/{$aidRequest->request_id}", [
            'title' => 'Too late',
            'category_id' => $aidRequest->category_id,
            'quantity' => 5,
            'urgency_level' => 'low',
            'location' => 'somewhere',
        ]);

        $this->assertDatabaseMissing('aid_requests', ['title' => 'Too late']);
    }
}
