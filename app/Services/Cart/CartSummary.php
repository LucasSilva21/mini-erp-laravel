<?php

namespace App\Services\Cart;

use App\Models\Coupon;

final class CartSummary
{
    /** @param  list<CartLine>  $lines */
    public function __construct(
        public readonly array $lines,
        public readonly int $subtotalCents,
        public readonly int $shippingCents,
        public readonly int $discountCents,
        public readonly ?Coupon $coupon,
    ) {
    }

    public function totalCents(): int
    {
        return max($this->subtotalCents + $this->shippingCents - $this->discountCents, 0);
    }

    public function isEmpty(): bool
    {
        return $this->lines === [];
    }
}
