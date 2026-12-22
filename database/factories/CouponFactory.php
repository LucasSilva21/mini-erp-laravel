<?php

namespace Database\Factories;

use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Coupon> */
class CouponFactory extends Factory
{
    protected $model = Coupon::class;

    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('CUPOM###')),
            'discount' => 10,
            'min_value' => 0,
            'expires_at' => now()->addMonth()->toDateString(),
        ];
    }

    public function expired(): static
    {
        return $this->state(['expires_at' => now()->subDay()->toDateString()]);
    }
}
