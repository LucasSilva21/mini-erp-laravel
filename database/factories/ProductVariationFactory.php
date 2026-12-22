<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariation;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ProductVariation> */
class ProductVariationFactory extends Factory
{
    protected $model = ProductVariation::class;

    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'variation_name' => fake()->colorName(),
            'stock' => 10,
            'price_override' => null,
        ];
    }
}
