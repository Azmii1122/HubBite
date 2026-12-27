<?php

namespace Database\Factories;

use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Store>
 */
class StoreFactory extends Factory
{
    protected $model = Store::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Warung '.fake()->unique()->words(2, true);

        return [
            'user_id' => User::factory()->merchant(),
            'store_name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'campus_hub' => 'Campus Hub - Central',
            'category' => 'Aneka Makanan',
            'description' => fake()->sentence(),
            'address' => fake()->streetAddress(),
            'contact' => '08'.fake()->numerify('##########'),
            'opening_time' => '08:00',
            'closing_time' => '21:00',
            'store_status' => 'open',
            'crowd_status' => 'low',
            'is_live' => true,
            'is_verified' => true,
            'allow_delivery' => true,
            'is_popular' => false,
            'rating' => 4.8,
            'rating_count' => '0 Ulasan',
            'distance' => '0.5 km',
            'delivery_time' => '15-25 min',
            'wallet_balance' => 0,
        ];
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'store_status' => 'closed',
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_verified' => false,
        ]);
    }

    public function offline(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_live' => false,
        ]);
    }
}
