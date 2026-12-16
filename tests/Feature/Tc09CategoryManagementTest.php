<?php

namespace Tests\Feature;

use App\Models\AidRequest;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TC09 — Category management (proposal Table 14).
 * Admin creates, edits and deactivates categories; deactivated
 * categories are rejected in new requests while existing requests
 * keep their valid category.
 */
class Tc09CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_category(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/categories', ['name' => 'shelter materials']);

        $this->assertDatabaseHas('categories', ['name' => 'shelter materials', 'is_active' => true]);
    }

    public function test_admin_renames_category(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create(['name' => 'medcine']);

        $this->actingAs($admin)->patch("/admin/categories/{$category->category_id}", [
            'name' => 'medicine',
            'is_active' => '1',
        ]);

        $this->assertDatabaseHas('categories', ['category_id' => $category->category_id, 'name' => 'medicine']);
    }

    public function test_admin_deactivates_category(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();

        $this->actingAs($admin)->patch("/admin/categories/{$category->category_id}", [
            'name' => $category->name,
            'is_active' => '0',
        ]);

        $this->assertDatabaseHas('categories', ['category_id' => $category->category_id, 'is_active' => false]);
    }

    public function test_deactivated_category_is_rejected_in_new_requests(): void
    {
        $admin = User::factory()->admin()->create();
        $requester = User::factory()->requester()->create();
        $category = Category::factory()->create(['is_active' => false]);

        $response = $this->actingAs($requester)->post('/requests', [
            'title' => 'Needs something',
            'category_id' => $category->category_id,
            'quantity' => 5,
            'urgency_level' => 'medium',
            'location' => 'Somewhere',
        ]);

        $response->assertSessionHasErrors('category_id');
        $this->assertDatabaseCount('aid_requests', 0);
    }

    public function test_existing_requests_keep_valid_category_after_deactivation(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();
        $aidRequest = AidRequest::factory()->create(['category_id' => $category->category_id]);

        $this->actingAs($admin)->patch("/admin/categories/{$category->category_id}", [
            'name' => $category->name,
            'is_active' => '0',
        ]);

        // The existing request is untouched and still resolves its category.
        $aidRequest->refresh();
        $this->assertSame($category->category_id, $aidRequest->category_id);
        $this->assertSame($category->name, $aidRequest->category->name);
    }

    public function test_duplicate_category_names_are_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        Category::factory()->create(['name' => 'food']);

        $response = $this->actingAs($admin)->post('/admin/categories', ['name' => 'food']);

        $response->assertSessionHasErrors('name');
    }

    public function test_non_admin_cannot_manage_categories(): void
    {
        $provider = User::factory()->provider()->create();

        $this->actingAs($provider)->post('/admin/categories', ['name' => 'sneaky'])->assertForbidden();
        $this->assertDatabaseMissing('categories', ['name' => 'sneaky']);
    }
}
