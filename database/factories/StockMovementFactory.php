<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Factories\Factory;

class StockMovementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'quantity' => $this->faker->randomFloat(2, 1, 100),
            'type' => StockMovement::TYPE_OPENING_BALANCE,
            'unit_cost' => null,
            'reason' => 'Factory seeded',
        ];
    }
}
