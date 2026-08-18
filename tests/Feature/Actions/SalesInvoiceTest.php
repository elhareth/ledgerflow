<?php

namespace Tests\Feature\Actions;

use App\Actions\CancelSalesInvoice;
use App\Actions\ConfirmSalesInvoice;
use App\Models\Product;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use App\Models\Setting;
use App\Models\StockMovement;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Test suite for Sales Invoice functionality.
 *
 * @package Tests\Feature
 */
class SalesInvoiceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test: Confirming sales invoice decreases stock.
     *
     * @return void
     */
    public function test_confirming_sales_invoice_decreases_stock()
    {
        $product = Product::factory()->create();

        // Add initial stock
        StockMovement::factory()->create([
            'product_id' => $product->id,
            'quantity' => 10,
            'type' => 'opening_balance',
        ]);

        $invoice = SalesInvoice::factory()->create(['status' => 'draft']);
        SalesInvoiceItem::factory()->create([
            'sales_invoice_id' => $invoice->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $action = new ConfirmSalesInvoice;
        $action->execute($invoice);

        $invoice->refresh();
        $this->assertEquals('confirmed', $invoice->status);

        $stock = StockMovement::where('product_id', $product->id)->sum('quantity');
        $this->assertEquals(8, $stock); // 10 - 2 = 8

        $saleMovements = $invoice->stockMovements;
        $this->assertCount(1, $saleMovements);
        $this->assertEquals(-2, $saleMovements->first()->quantity);
        $this->assertEquals('sale_out', $saleMovements->first()->type);
    }

    /**
     * Test: Confirming sales invoice rejects insufficient stock.
     *
     * @return void
     */
    public function test_confirming_sales_invoice_rejects_insufficient_stock()
    {
        $product = Product::factory()->create();

        // Add initial stock
        StockMovement::factory()->create([
            'product_id' => $product->id,
            'quantity' => 5,
            'type' => 'opening_balance',
        ]);

        $invoice = SalesInvoice::factory()->create(['status' => 'draft']);
        SalesInvoiceItem::factory()->create([
            'sales_invoice_id' => $invoice->id,
            'product_id' => $product->id,
            'quantity' => 10, // More than we have
        ]);

        $action = new ConfirmSalesInvoice;

        $this->expectException(Exception::class);
        $this->expectExceptionMessage("Insufficient stock for product: {$product->name}");

        $action->execute($invoice);
    }

    /**
     * Test: Confirming sales invoice allows negative stock if setting enabled.
     *
     * @return void
     */
    public function test_confirming_sales_invoice_allows_negative_stock_if_setting_enabled()
    {
        Setting::create(['key' => 'allow_negative_stock', 'value' => 'true']);

        $product = Product::factory()->create();

        $invoice = SalesInvoice::factory()->create(['status' => 'draft']);
        SalesInvoiceItem::factory()->create([
            'sales_invoice_id' => $invoice->id,
            'product_id' => $product->id,
            'quantity' => 10,
        ]);

        $action = new ConfirmSalesInvoice;
        $action->execute($invoice);

        $invoice->refresh();
        $this->assertEquals('confirmed', $invoice->status);

        $stock = StockMovement::where('product_id', $product->id)->sum('quantity');
        $this->assertEquals(-10, $stock);
    }

    /**
     * Test: Canceling confirmed sales invoice reverses stock.
     *
     * @return void
     */
    public function test_canceling_confirmed_sales_invoice_reverses_stock()
    {
        $product = Product::factory()->create();

        // Add initial stock
        StockMovement::factory()->create([
            'product_id' => $product->id,
            'quantity' => 10,
            'type' => 'opening_balance',
        ]);

        $invoice = SalesInvoice::factory()->create(['status' => 'confirmed']);
        SalesInvoiceItem::factory()->create([
            'sales_invoice_id' => $invoice->id,
            'product_id' => $product->id,
            'quantity' => 3,
        ]);

        // Mock the initial stock movement of confirmation
        $invoice->stockMovements()->create([
            'product_id' => $product->id,
            'quantity' => -3,
            'type' => 'sale_out',
        ]);

        $action = new CancelSalesInvoice;
        $action->execute($invoice);

        $invoice->refresh();
        $this->assertEquals('cancelled', $invoice->status);

        $stock = StockMovement::where('product_id', $product->id)->sum('quantity');
        $this->assertEquals(10, $stock); // 10 - 3 + 3 = 10

        $movements = $invoice->stockMovements;
        $this->assertCount(2, $movements); // sale_out and sale_return_in
        $this->assertEquals('sale_return_in', $movements->last()->type);
        $this->assertEquals(3, $movements->last()->quantity);
    }
}
