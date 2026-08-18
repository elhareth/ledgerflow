<?php

namespace Tests\Feature\Api;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Test suite for Api Stock functionality.
 *
 * @package Tests\Feature
 */
class ApiStockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Role::create(['name' => 'Administrator']);
        $this->user = User::factory()->create();
        $this->user->assignRole('Administrator');
    }

    /**
     * Test: Can get stock summary.
     *
     * @return void
     */
    public function test_can_get_stock_summary()
    {
        $product1 = Product::factory()->create();
        $product2 = Product::factory()->create();

        StockMovement::factory()->create(['product_id' => $product1->id, 'quantity' => 10]);
        StockMovement::factory()->create(['product_id' => $product1->id, 'quantity' => -2]);
        StockMovement::factory()->create(['product_id' => $product2->id, 'quantity' => 5]);

        $response = $this->actingAs($this->user, 'sanctum')->getJson('/api/v1/stock/summary');

        $response->assertStatus(200);
        $data = $response->json('data.data');
        $this->assertCount(2, $data);

        $p1 = collect($data)->firstWhere('product_id', $product1->id);
        $this->assertEquals(8, $p1['current_stock']);
    }
}
