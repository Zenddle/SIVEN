<?php

namespace Database\Factories;

use App\Models\Sale;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sale>
 */
class SaleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'total_amount' => $this->faker->numberBetween(10000, 500000),
            'channel' => $this->faker->randomElement(['pos', 'online']),
            'invoice_no' => 'INV-'.strtoupper($this->faker->unique()->bothify('########')),
            'status' => 'success',
        ];
    }
}
