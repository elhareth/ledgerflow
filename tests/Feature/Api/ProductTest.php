<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Test suite for Product functionality.
 *
 * @package Tests\Feature
 */
class ProductTest extends TestCase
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
     * Test: Unauthenticated cannot access products.
     *
     * @return void
     */
    public function test_unauthenticated_cannot_access_products()
    {
        $response = $this->getJson('/api/v1/products');
        $response->assertStatus(401);
    }

    /**
     * Test: Administrator can view any products with relations.
     *
     * @return void
     */
    public function test_administrator_can_view_any_products_with_relations()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrator');

        Product::factory(3)->create();

        $response = $this->actingAs($admin)->getJson('/api/v1/products');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => ['id', 'name', 'category', 'unit', 'default_purchase_price', 'default_sale_price'],
            ],
        ]);
    }

    /**
     * Test: Sales user can view any products.
     *
     * @return void
     */
    public function test_sales_user_can_view_any_products()
    {
        $user = User::factory()->create();
        $user->assignRole('Sales User');

        $response = $this->actingAs($user)->getJson('/api/v1/products');
        $response->assertStatus(200);
    }

    /**
     * Test: Administrator can create product.
     *
     * @return void
     */
    public function test_administrator_can_create_product()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrator');

        $category = Category::factory()->create();
        $unit = Unit::factory()->create();

        $response = $this->actingAs($admin)->postJson('/api/v1/products', [
            'name' => 'New Product',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'sku' => 'PROD-123',
            'barcode' => '123456789',
            'default_purchase_price' => 10.50,
            'default_sale_price' => 20.00,
            'is_active' => true,
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('products', ['name' => 'New Product', 'sku' => 'PROD-123']);
    }

    /**
     * Test: Sales user cannot create product.
     *
     * @return void
     */
    public function test_sales_user_cannot_create_product()
    {
        $user = User::factory()->create();
        $user->assignRole('Sales User');

        $category = Category::factory()->create();
        $unit = Unit::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/v1/products', [
            'name' => 'New Product',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
        ]);

        $response->assertStatus(403);
    }

    /**
     * Test: Administrator can update product.
     *
     * @return void
     */
    public function test_administrator_can_update_product()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrator');
        $product = Product::factory()->create();

        $response = $this->actingAs($admin)->putJson("/api/v1/products/{$product->id}", [
            'name' => 'Updated Product',
            'category_id' => $product->category_id,
            'unit_id' => $product->unit_id,
            'is_active' => false,
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'Updated Product']);
    }

    /**
     * Test: Administrator can delete product.
     *
     * @return void
     */
    public function test_administrator_can_delete_product()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrator');
        $product = Product::factory()->create();

        $response = $this->actingAs($admin)->deleteJson("/api/v1/products/{$product->id}");

        $response->assertStatus(204);
        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }

    /**
     * Test: Product validation failure with error envelope.
     *
     * @return void
     */
    public function test_product_validation_failure_with_error_envelope()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrator');

        $response = $this->actingAs($admin)->postJson('/api/v1/products', []);

        $response->assertStatus(422);
        // Ensure proper error envelope format
        $response->assertJsonStructure(['message', 'errors' => ['name', 'category_id', 'unit_id']]);
    }
}
