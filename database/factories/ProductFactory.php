<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\User;
use App\Services\StockService;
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
            'is_active' => fake()->boolean(80),
        ];
    }

    /**
     * Create the product with an initial stock movement.
     */
    public function withStock(int $quantity = 10, ?User $actor = null): static
    {
        return $this->afterCreating(function (Product $product) use ($quantity, $actor): void {
            if ($quantity <= 0) {
                return;
            }

            $actor ??= User::factory()->create();

            app(StockService::class)->recordInitial($product, $quantity, $actor);
        });
    }
}
