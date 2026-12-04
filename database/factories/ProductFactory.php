<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'user_id' => User::factory(),
            'sku' => fake()->unique()->bothify('???-########'),
            'name' => fake()->words(3, true),
            'price' => fake()->randomFloat(2, 0, 100000),
            'stock_quantity' => fake()->numberBetween(0, 100),
        ];
    }
}
