<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Test suite for Category functionality.
 *
 * @package Tests\Feature
 */
class CategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Role::firstOrCreate(['name' => 'Administrator']);
        Role::firstOrCreate(['name' => 'Sales User']);
        Role::firstOrCreate(['name' => 'Inventory User']);
    }

    /**
     * Test: Unauthenticated cannot access categories.
     *
     * @return void
     */
    public function test_unauthenticated_cannot_access_categories()
    {
        $response = $this->getJson('/api/v1/categories');
        $response->assertStatus(401);
    }

    /**
     * Test: Administrator can view any categories.
     *
     * @return void
     */
    public function test_administrator_can_view_any_categories()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrator');

        Category::factory(3)->create();

        $response = $this->actingAs($admin)->getJson('/api/v1/categories');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => ['id', 'name', 'is_active'],
            ],
        ]);
    }

    /**
     * Test: Sales user can view any categories.
     *
     * @return void
     */
    public function test_sales_user_can_view_any_categories()
    {
        $user = User::factory()->create();
        $user->assignRole('Sales User');

        $response = $this->actingAs($user)->getJson('/api/v1/categories');
        $response->assertStatus(200);
    }

    /**
     * Test: Administrator can create category.
     *
     * @return void
     */
    public function test_administrator_can_create_category()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrator');

        $response = $this->actingAs($admin)->postJson('/api/v1/categories', [
            'name' => 'New Category',
            'is_active' => true,
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('categories', ['name' => 'New Category']);
    }

    /**
     * Test: Sales user cannot create category.
     *
     * @return void
     */
    public function test_sales_user_cannot_create_category()
    {
        $user = User::factory()->create();
        $user->assignRole('Sales User');

        $response = $this->actingAs($user)->postJson('/api/v1/categories', [
            'name' => 'New Category',
            'is_active' => true,
        ]);

        $response->assertStatus(403);
    }

    /**
     * Test: Administrator can update category.
     *
     * @return void
     */
    public function test_administrator_can_update_category()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrator');
        $category = Category::factory()->create();

        $response = $this->actingAs($admin)->putJson("/api/v1/categories/{$category->id}", [
            'name' => 'Updated Category',
            'is_active' => false,
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Updated Category']);
    }

    /**
     * Test: Administrator can delete category.
     *
     * @return void
     */
    public function test_administrator_can_delete_category()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrator');
        $category = Category::factory()->create();

        $response = $this->actingAs($admin)->deleteJson("/api/v1/categories/{$category->id}");

        $response->assertStatus(204);
        $this->assertSoftDeleted('categories', ['id' => $category->id]);
    }

    /**
     * Test: Category validation failure.
     *
     * @return void
     */
    public function test_category_validation_failure()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrator');

        $response = $this->actingAs($admin)->postJson('/api/v1/categories', []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name']);
    }
}
