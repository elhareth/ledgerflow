<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\PurchaseInvoice;
use Illuminate\Database\Eloquent\Factories\Factory;

class PurchaseInvoiceItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'purchase_invoice_id' => PurchaseInvoice::factory(),
            'product_id' => Product::factory(),
            'description_snapshot' => $this->faker->word,
            'quantity' => $this->faker->randomFloat(2, 1, 100),
            'unit_price_snapshot' => $this->faker->randomFloat(2, 5, 500),
            'line_total' => function (array $attributes) {
                return $attributes['quantity'] * $attributes['unit_price_snapshot'];
            },
        ];
    }
}
