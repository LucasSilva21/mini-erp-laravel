<?php

namespace App\Services\Cart;

use App\Models\Product;
use App\Models\ProductVariation;

final class CartLine
{
    public function __construct(
        public readonly string $key,
        public readonly Product $product,
        public readonly ?ProductVariation $variation,
        public readonly int $quantity,
        public readonly int $unitCents,
    ) {
    }

    public function name(): string
    {
        return $this->variation
            ? "{$this->product->name} - {$this->variation->variation_name}"
            : $this->product->name;
    }

    public function totalCents(): int
    {
        return $this->unitCents * $this->quantity;
    }
}
