<?php

namespace Tests\Feature\Api;

use App\Models\Product;
use App\Models\SalesInvoice;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Test suite for Api Sales Invoice functionality.
 *
 * @package Tests\Feature
 */
class ApiSalesInvoiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Role::create(['name' => 'Administrator']);
        Role::create(['name' => 'Inventory User']);
        $this->user = User::factory()->create();
        $this->user->assignRole('Administrator');
    }

    /**
     * Test: Can create draft sales invoice.
     *
     * @return void
     */
    public function test_can_create_draft_sales_invoice()
    {
        $product = Product::factory()->create(['default_sale_price' => 50]);

        $response = $this->actingAs($this->user, 'sanctum')->postJson('/api/v1/sales-invoices', [
            'invoice_number' => 'INV-001',
            'date' => now()->format('Y-m-d'),
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'unit_price_snapshot' => 50,
                ],
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.status', 'draft');

        $this->assertEquals(100, (float) $response->json('data.total'));
    }

    /**
     * Test: Can confirm sales invoice with sufficient stock.
     *
     * @return void
     */
    public function test_can_confirm_sales_invoice_with_sufficient_stock()
    {
        $product = Product::factory()->create();
        StockMovement::factory()->create(['product_id' => $product->id, 'quantity' => 10, 'type' => 'opening_balance']);

        $invoice = SalesInvoice::factory()->create(['status' => 'draft']);
        $invoice->items()->create([
            'product_id' => $product->id,
            'quantity' => 5,
            'unit_price_snapshot' => 50,
            'line_total' => 250,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')->postJson("/api/v1/sales-invoices/{$invoice->id}/confirm");

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'confirmed');

        $stock = StockMovement::where('product_id', $product->id)->sum('quantity');
        $this->assertEquals(5, $stock);
    }

    /**
     * Test: Confirm rejects insufficient stock.
     *
     * @return void
     */
    public function test_confirm_rejects_insufficient_stock()
    {
        $product = Product::factory()->create();
        // 0 stock

        $invoice = SalesInvoice::factory()->create(['status' => 'draft']);
        $invoice->items()->create([
            'product_id' => $product->id,
            'quantity' => 5,
            'unit_price_snapshot' => 50,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')->postJson("/api/v1/sales-invoices/{$invoice->id}/confirm");

        $response->assertStatus(409)
            ->assertJsonPath('message', 'Insufficient stock for product: ' . $product->name);
    }

    /**
     * Test: Forbidden role cannot confirm.
     *
     * @return void
     */
    public function test_forbidden_role_cannot_confirm()
    {
        $inventoryUser = User::factory()->create();
        $inventoryUser->assignRole('Inventory User'); // cannot manage sales
        $invoice = SalesInvoice::factory()->create();

        $response = $this->actingAs($inventoryUser, 'sanctum')->postJson("/api/v1/sales-invoices/{$invoice->id}/confirm");

        $response->assertStatus(403);
    }

    /**
     * Test: Can cancel and restore stock.
     *
     * @return void
     */
    public function test_can_cancel_and_restore_stock()
    {
        $product = Product::factory()->create();
        StockMovement::factory()->create(['product_id' => $product->id, 'quantity' => 10, 'type' => 'opening_balance']);

        $invoice = SalesInvoice::factory()->create(['status' => 'confirmed']);
        $invoice->items()->create([
            'product_id' => $product->id,
            'quantity' => 5,
            'unit_price_snapshot' => 50,
        ]);
        // mock confirmation out movement
        $invoice->stockMovements()->create(['product_id' => $product->id, 'quantity' => -5, 'type' => 'sale_out']);

        $response = $this->actingAs($this->user, 'sanctum')->postJson("/api/v1/sales-invoices/{$invoice->id}/cancel");

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'cancelled');

        $stock = StockMovement::where('product_id', $product->id)->sum('quantity');
        $this->assertEquals(10, $stock);
    }
}
