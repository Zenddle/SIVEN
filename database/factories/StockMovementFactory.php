<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(['initial', 'restock', 'sale', 'adjustment']);
        $amount = fake()->numberBetween(1, 100);

        $quantityChange = match ($type) {
            'sale' => -$amount,
            'adjustment' => fake()->element([-1, 1]) * $amount,
            default => $amount,
        };

        return [
            'product_id' => Product::factory(),
            'sale_id' => $type === 'sale' ? Sale::factory() : null,
            'type' => $type,
            'quantity_change' => $quantityChange,
            'stock_after' => fake()->numberBetween(0, 1000),
            'note' => $type === 'adjustment' ? fake()->sentence(3) : null,
            'created_by' => User::factory(),
        ];
    }
}
