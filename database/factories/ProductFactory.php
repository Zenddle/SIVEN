<?php

namespace Database\Factories;

use App\Models\Product;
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
            'sku' => fake()->unique()->bothify('SKU-####??'),
            'name' => fake()->unique()->words(3, true),
            'price' => fake()->numerify('####.##'),
            'stock' => fake()->numberBetween(0, 500),
            'is_active' => fake()->boolean(80),
        ];
    }
}
