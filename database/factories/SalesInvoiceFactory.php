<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class SalesInvoiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'invoice_number' => 'SI-'.$this->faker->unique()->numberBetween(1000, 9999),
            'customer_id' => Customer::factory(),
            'date' => now(),
            'status' => 'draft',
            'created_by' => User::factory(),
        ];
    }
}
