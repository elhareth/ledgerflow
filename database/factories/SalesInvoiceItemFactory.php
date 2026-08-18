<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\SalesInvoice;
use Illuminate\Database\Eloquent\Factories\Factory;

class SalesInvoiceItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'sales_invoice_id' => SalesInvoice::factory(),
            'product_id' => Product::factory(),
            'quantity' => $this->faker->numberBetween(1, 10),
            'unit_price_snapshot' => $this->faker->randomFloat(2, 10, 500),
            'line_discount' => 0,
            'tax' => 0,
        ];
    }
}
