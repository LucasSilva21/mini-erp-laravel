<?php

namespace App\Services;

/**
 * Regras de frete (valores em centavos):
 *  - subtotal de R$ 52,00 a R$ 166,59 => R$ 15,00
 *  - subtotal acima de R$ 200,00       => grátis
 *  - demais casos                      => R$ 20,00 (carrinho vazio não paga frete)
 */
final class ShippingCalculator
{
    public const MIN_REDUCED = 5200;

    public const MAX_REDUCED = 16659;

    public const FREE_ABOVE = 20000;

    public const FEE_REDUCED = 1500;

    public const FEE_STANDARD = 2000;

    public static function forSubtotal(int $subtotalCents): int
    {
        if ($subtotalCents <= 0 || $subtotalCents > self::FREE_ABOVE) {
            return 0;
        }

        if ($subtotalCents >= self::MIN_REDUCED && $subtotalCents <= self::MAX_REDUCED) {
            return self::FEE_REDUCED;
        }

        return self::FEE_STANDARD;
    }
}
