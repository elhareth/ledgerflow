<?php

namespace Tests\Feature\Actions;

use App\Actions\CancelPurchaseInvoice;
use App\Actions\ConfirmPurchaseInvoice;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceItem;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Test suite for Purchase Invoice functionality.
 *
 * @package Tests\Feature
 */
class PurchaseInvoiceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test: Draft invoice can be confirmed.
     *
     * @return void
     */
    public function test_draft_invoice_can_be_confirmed()
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $invoice = PurchaseInvoice::factory()->create(['status' => PurchaseInvoice::STATUS_DRAFT]);
        $item = PurchaseInvoiceItem::factory()->create([
            'purchase_invoice_id' => $invoice->id,
            'product_id' => $product->id,
            'quantity' => 10,
        ]);

        $action = new ConfirmPurchaseInvoice;
        $action->execute($invoice, $user);

        $invoice->refresh();

        $this->assertEquals(PurchaseInvoice::STATUS_CONFIRMED, $invoice->status);
        $this->assertNotNull($invoice->confirmed_at);
        $this->assertEquals($user->id, $invoice->confirmed_by);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'quantity' => 10,
            'type' => StockMovement::TYPE_PURCHASE_IN,
            'reference_type' => PurchaseInvoice::class,
            'reference_id' => $invoice->id,
        ]);
    }

    /**
     * Test: Already confirmed invoice cannot be confirmed again.
     *
     * @return void
     */
    public function test_already_confirmed_invoice_cannot_be_confirmed_again()
    {
        $user = User::factory()->create();
        $invoice = PurchaseInvoice::factory()->create(['status' => PurchaseInvoice::STATUS_CONFIRMED]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Only draft invoices can be confirmed.');

        $action = new ConfirmPurchaseInvoice;
        $action->execute($invoice, $user);
    }

    /**
     * Test: Draft invoice can be cancelled without stock changes.
     *
     * @return void
     */
    public function test_draft_invoice_can_be_cancelled_without_stock_changes()
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $invoice = PurchaseInvoice::factory()->create(['status' => PurchaseInvoice::STATUS_DRAFT]);
        $item = PurchaseInvoiceItem::factory()->create([
            'purchase_invoice_id' => $invoice->id,
            'product_id' => $product->id,
            'quantity' => 10,
        ]);

        $action = new CancelPurchaseInvoice;
        $action->execute($invoice, $user);

        $invoice->refresh();

        $this->assertEquals(PurchaseInvoice::STATUS_CANCELLED, $invoice->status);
        $this->assertDatabaseMissing('stock_movements', [
            'reference_type' => PurchaseInvoice::class,
            'reference_id' => $invoice->id,
        ]);
    }

    /**
     * Test: Confirmed invoice can be cancelled with reverse stock movements.
     *
     * @return void
     */
    public function test_confirmed_invoice_can_be_cancelled_with_reverse_stock_movements()
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $invoice = PurchaseInvoice::factory()->create(['status' => PurchaseInvoice::STATUS_DRAFT]);
        $item = PurchaseInvoiceItem::factory()->create([
            'purchase_invoice_id' => $invoice->id,
            'product_id' => $product->id,
            'quantity' => 10,
        ]);

        $confirm = new ConfirmPurchaseInvoice;
        $confirm->execute($invoice, $user);

        $cancel = new CancelPurchaseInvoice;
        $cancel->execute($invoice, $user);

        $invoice->refresh();
        $this->assertEquals(PurchaseInvoice::STATUS_CANCELLED, $invoice->status);

        // Should have the original inbound movement
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'quantity' => 10,
            'type' => StockMovement::TYPE_PURCHASE_IN,
            'reference_id' => $invoice->id,
        ]);

        // Should have the reverse outbound movement
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'quantity' => 10,
            'type' => StockMovement::TYPE_PURCHASE_RETURN_OUT,
            'reference_id' => $invoice->id,
        ]);
    }
}
