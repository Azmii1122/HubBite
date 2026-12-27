<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Voucher;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Voucher>
 */
class VoucherFactory extends Factory
{
    protected $model = Voucher::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'HB-'.strtoupper(Str::random(8)),
            'name' => 'Promo '.fake()->words(2, true),
            'description' => fake()->optional()->sentence(),
            'discount_type' => Voucher::TYPE_FIXED,
            'discount_value' => 5000,
            'min_order_amount' => 15000,
            'max_discount' => null,
            'usage_limit' => 100,
            'used_count' => 0,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDays(14),
            'is_active' => true,
            'created_by' => User::factory()->admin(),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'starts_at' => now()->subDays(10),
            'expires_at' => now()->subDay(),
            'is_active' => true,
        ]);
    }

    public function scheduled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'starts_at' => now()->addDays(2),
            'expires_at' => now()->addDays(10),
            'is_active' => true,
        ]);
    }

    public function exhausted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'usage_limit' => 5,
            'used_count' => 5,
            'is_active' => true,
        ]);
    }

    public function percentage(float $percent = 20, ?float $maxDiscount = 10000): static
    {
        return $this->state(fn (array $attributes): array => [
            'discount_type' => Voucher::TYPE_PERCENTAGE,
            'discount_value' => $percent,
            'max_discount' => $maxDiscount,
        ]);
    }
}
