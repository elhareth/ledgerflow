<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sku' => fake()->unique()->numerify('SKU-####'),
            'barcode' => fake()->ean13(),
            'name' => fake()->words(3, true),
            'category_id' => Category::factory(),
            'unit_id' => Unit::factory(),
            'default_purchase_price' => fake()->randomFloat(2, 1, 100),
            'default_sale_price' => fake()->randomFloat(2, 20, 200),
            'min_stock_level' => fake()->randomFloat(2, 5, 20),
            'is_active' => true,
            'notes' => fake()->sentence(),
        ];
    }
}
