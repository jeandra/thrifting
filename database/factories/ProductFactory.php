<?php

namespace Database\Factories;

use App\Enums\ProductCondition;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $name = Str::title(fake()->unique()->words(3, true));

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1000, 999999),
            'description' => fake()->paragraph(),
            'price' => 150000,
            'compare_at_price' => null,
            'brand' => fake()->company(),
            'size_label' => 'M',
            'measurements' => ['chest_cm' => 56, 'length_cm' => 70],
            'material' => 'Cotton',
            'color' => 'Black',
            'condition' => ProductCondition::Good,
            'defects' => null,
            'care_instructions' => null,
            'is_one_of_one' => true,
            'quantity' => 1,
            'is_published' => true,
            'published_at' => now(),
            'seo_title' => null,
            'seo_description' => null,
        ];
    }

    public function unpublished(): static
    {
        return $this->state(fn () => ['is_published' => false, 'published_at' => null]);
    }

    public function soldOut(): static
    {
        return $this->state(fn () => ['quantity' => 0]);
    }

    public function oneOfOne(): static
    {
        return $this->state(fn () => ['is_one_of_one' => true, 'quantity' => 1]);
    }

    public function limited(int $quantity = 3): static
    {
        return $this->state(fn () => ['is_one_of_one' => false, 'quantity' => $quantity]);
    }
}
