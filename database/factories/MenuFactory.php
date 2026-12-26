<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Menu>
 */
class MenuFactory extends Factory
{
    protected $model = Menu::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Menu '.fake()->unique()->words(2, true);

        return [
            'store_id' => Store::factory(),
            'category_id' => null,
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'description' => fake()->sentence(),
            'price' => fake()->numberBetween(10, 35) * 1000,
            'discount_price' => null,
            'image' => null,
            'stock' => 25,
            'availability_status' => true,
            'is_bestseller' => false,
            'is_popular_campus' => false,
        ];
    }

    public function unavailable(): static
    {
        return $this->state(fn (array $attributes): array => [
            'availability_status' => false,
            'stock' => 0,
        ]);
    }

    public function forCategory(Category $category): static
    {
        return $this->state(fn (array $attributes): array => [
            'category_id' => $category->id,
        ]);
    }
}
