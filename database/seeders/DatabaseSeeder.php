<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Category;
use App\Models\Unit;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Customer;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceItem;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use App\Actions\ConfirmPurchaseInvoice;
use App\Actions\ConfirmSalesInvoice;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Settings & Roles
        $this->call([
            RolesAndPermissionsSeeder::class,
            SettingSeeder::class,
        ]);

        // 2. Users
        $manager = User::firstOrCreate(['email' => 'manager@ledgerflow.com'], [
            'name' => 'Store Manager',
            'username' => 'manager',
            'password' => Hash::make('password'),
            'locale' => 'en',
        ]);
        $manager->assignRole('Inventory User');

        // 3. Master Data
        $categories = [
            'Electronics' => 'الأجهزة الإلكترونية',
            'Office Supplies' => 'مستلزمات مكتبية',
            'Furniture' => 'أثاث',
            'Beverages' => 'مشروبات'
        ];
        
        foreach ($categories as $en => $ar) {
            Category::create(['name' => $en, 'description' => $ar]);
        }

        $units = [
            'Piece' => 'Pcs',
            'Box' => 'Box',
            'Kilogram' => 'Kg',
        ];
        foreach ($units as $name => $abbr) {
            Unit::create(['name' => $name, 'abbreviation' => $abbr]);
        }

        $suppliers = [
            ['name' => 'Tech World Distributors', 'email' => 'sales@techworld.com', 'phone' => '+1234567890'],
            ['name' => 'OfficeMax Wholesale', 'email' => 'orders@officemax.com', 'phone' => '+1987654321'],
        ];
        foreach ($suppliers as $s) {
            Supplier::create($s);
        }

        $customers = [
            ['name' => 'Acme Corporation', 'email' => 'billing@acme.com', 'phone' => '+1122334455'],
            ['name' => 'Ahmed Ali', 'email' => 'ahmed@example.com', 'phone' => '+1555666777'],
        ];
        foreach ($customers as $c) {
            Customer::create($c);
        }

        // 4. Products
        $products = [
            ['name' => 'Wireless Mouse', 'sku' => 'ELEC-001', 'category_id' => 1, 'unit_id' => 1, 'default_purchase_price' => 15.00, 'default_sale_price' => 25.50],
            ['name' => 'Mechanical Keyboard', 'sku' => 'ELEC-002', 'category_id' => 1, 'unit_id' => 1, 'default_purchase_price' => 55.00, 'default_sale_price' => 89.99],
            ['name' => 'A4 Paper Ream', 'sku' => 'OFF-001', 'category_id' => 2, 'unit_id' => 2, 'default_purchase_price' => 3.00, 'default_sale_price' => 5.00],
            ['name' => 'Ergonomic Chair', 'sku' => 'FURN-001', 'category_id' => 3, 'unit_id' => 1, 'default_purchase_price' => 120.00, 'default_sale_price' => 199.00],
            ['name' => 'Mineral Water Case', 'sku' => 'BEV-001', 'category_id' => 4, 'unit_id' => 2, 'default_purchase_price' => 8.00, 'default_sale_price' => 12.00],
        ];
        foreach ($products as $p) {
            Product::create($p);
        }

        // 5. Operations (Purchase Invoices to add stock)
        $purchase = PurchaseInvoice::create([
            'supplier_id' => 1,
            'date' => now()->subDays(5)->format('Y-m-d'),
            'invoice_number' => 'PO-2026-001',
            'status' => 'draft',
            'notes' => 'Initial stock order'
        ]);

        PurchaseInvoiceItem::create(['purchase_invoice_id' => $purchase->id, 'product_id' => 1, 'quantity' => 100, 'unit_price_snapshot' => 15.00, 'line_total' => 1500.00]);
        PurchaseInvoiceItem::create(['purchase_invoice_id' => $purchase->id, 'product_id' => 2, 'quantity' => 50, 'unit_price_snapshot' => 55.00, 'line_total' => 2750.00]);
        
        // Confirm it
        app(ConfirmPurchaseInvoice::class)->execute($purchase);

        // Another purchase
        $purchase2 = PurchaseInvoice::create([
            'supplier_id' => 2,
            'date' => now()->subDays(2)->format('Y-m-d'),
            'invoice_number' => 'PO-2026-002',
            'status' => 'draft',
            'notes' => 'Office supplies restock'
        ]);
        PurchaseInvoiceItem::create(['purchase_invoice_id' => $purchase2->id, 'product_id' => 3, 'quantity' => 200, 'unit_price_snapshot' => 3.00, 'line_total' => 600.00]);
        PurchaseInvoiceItem::create(['purchase_invoice_id' => $purchase2->id, 'product_id' => 4, 'quantity' => 10, 'unit_price_snapshot' => 120.00, 'line_total' => 1200.00]);
        app(ConfirmPurchaseInvoice::class)->execute($purchase2);

        // 6. Operations (Sales Invoices to reduce stock)
        $sale = SalesInvoice::create([
            'customer_id' => 1,
            'date' => now()->subDay()->format('Y-m-d'),
            'invoice_number' => 'INV-2026-001',
            'status' => 'draft',
            'notes' => 'Corporate order'
        ]);
        SalesInvoiceItem::create(['sales_invoice_id' => $sale->id, 'product_id' => 1, 'quantity' => 5, 'unit_price_snapshot' => 25.50, 'line_total' => 127.50]);
        SalesInvoiceItem::create(['sales_invoice_id' => $sale->id, 'product_id' => 2, 'quantity' => 2, 'unit_price_snapshot' => 89.99, 'line_total' => 179.98]);
        SalesInvoiceItem::create(['sales_invoice_id' => $sale->id, 'product_id' => 4, 'quantity' => 1, 'unit_price_snapshot' => 199.00, 'line_total' => 199.00]);
        app(ConfirmSalesInvoice::class)->execute($sale);

        // Draft sale
        $sale2 = SalesInvoice::create([
            'customer_id' => 2,
            'date' => now()->format('Y-m-d'),
            'invoice_number' => 'INV-2026-002',
            'status' => 'draft',
            'notes' => 'Pending payment'
        ]);
        SalesInvoiceItem::create(['sales_invoice_id' => $sale2->id, 'product_id' => 3, 'quantity' => 10, 'unit_price_snapshot' => 5.00, 'line_total' => 50.00]);
    }
}
