<?php

namespace Database\Factories;

use App\Models\PurchaseInvoice;
use Illuminate\Database\Eloquent\Factories\Factory;

class PurchaseInvoiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'invoice_number' => 'PI-'.$this->faker->unique()->numberBetween(1000, 9999),
            'supplier_id' => null,
            'date' => now()->toDateString(),
            'status' => PurchaseInvoice::STATUS_DRAFT,
            'subtotal' => 0,
            'discount' => 0,
            'tax' => 0,
            'total' => 0,
            'paid_amount' => 0,
            'due_amount' => 0,
        ];
    }
}
