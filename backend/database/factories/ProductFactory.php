<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('###'),
            'description' => fake()->paragraph(),
            'image_url' => fake()->imageUrl(600, 900),
            'rating' => fake()->randomFloat(2, 3, 5),
            'rating_count' => fake()->numberBetween(10, 8000),
            'popularity_score' => fake()->numberBetween(0, 100),
            'is_preorder' => false,
            'release_date' => fake()->date(),
            'is_active' => true,
        ];
    }
}
