<?php

namespace App\Services\Cart;

use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Services\ShippingCalculator;
use App\Support\Money;

/**
 * Carrinho guardado na sessão. A sessão guarda só ids e quantidades: nome e
 * preço são sempre lidos do banco, então nunca ficam desatualizados.
 */
class CartService
{
    private const CART = 'cart';

    private const COUPON = 'cart_coupon_id';

    public const MAX_QUANTITY = 99;

    public static function lineKey(int $productId, ?int $variationId): string
    {
        return $productId.'-'.($variationId ?? 0);
    }

    public function add(Product $product, ?ProductVariation $variation, int $quantity): void
    {
        if ($quantity < 1 || $quantity > self::MAX_QUANTITY) {
            throw new CartException('Quantidade inválida (de 1 a '.self::MAX_QUANTITY.').');
        }

        $product->loadMissing('variations');

        if ($product->variations->isNotEmpty()) {
            if ($variation === null) {
                throw new CartException('Escolha uma variação do produto.');
            }
            if ($variation->product_id !== $product->id) {
                throw new CartException('Variação inválida para este produto.');
            }
        } else {
            $variation = null;
        }

        $key = self::lineKey($product->id, $variation?->id);
        $cart = session(self::CART, []);
        $newQuantity = ($cart[$key]['quantity'] ?? 0) + $quantity;

        if ($newQuantity > self::MAX_QUANTITY) {
            throw new CartException('Máximo de '.self::MAX_QUANTITY.' unidades por item.');
        }
        if ($variation !== null && $newQuantity > $variation->stock) {
            throw new CartException("Estoque insuficiente: restam {$variation->stock} unidade(s) de {$product->name} - {$variation->variation_name}.");
        }

        $cart[$key] = [
            'product_id' => $product->id,
            'variation_id' => $variation?->id,
            'quantity' => $newQuantity,
        ];
        session([self::CART => $cart]);
    }

    public function remove(string $key): void
    {
        $cart = session(self::CART, []);
        unset($cart[$key]);
        session([self::CART => $cart]);
    }

    public function applyCoupon(string $code): void
    {
        $coupon = Coupon::where('code', Coupon::normalizeCode($code))->first();

        if ($coupon === null || ! $coupon->isValid()) {
            throw new CartException('Cupom inválido ou expirado.');
        }

        $subtotal = $this->summary()->subtotalCents;
        if ($subtotal < $coupon->minValueCents()) {
            throw new CartException('Este cupom exige compras a partir de '.Money::brl($coupon->minValueCents()).'.');
        }

        session([self::COUPON => $coupon->id]);
    }

    public function removeCoupon(): void
    {
        session()->forget(self::COUPON);
    }

    public function clear(): void
    {
        session()->forget([self::CART, self::COUPON]);
    }

    public function summary(): CartSummary
    {
        $lines = $this->lines();
        $subtotal = array_sum(array_map(fn (CartLine $line) => $line->totalCents(), $lines));

        $coupon = $this->activeCoupon($subtotal);
        $discount = $coupon?->discountCentsFor($subtotal) ?? 0;

        return new CartSummary($lines, $subtotal, ShippingCalculator::forSubtotal($subtotal), $discount, $coupon);
    }

    /** @return list<CartLine> */
    private function lines(): array
    {
        $cart = session(self::CART, []);
        if ($cart === []) {
            return [];
        }

        $products = Product::with('variations')
            ->whereIn('id', array_column($cart, 'product_id'))
            ->get()
            ->keyBy('id');

        $lines = [];
        foreach ($cart as $key => $entry) {
            $product = $products->get($entry['product_id']);
            $variation = $entry['variation_id'] ? $product?->variations->firstWhere('id', $entry['variation_id']) : null;

            // Produto/variação removidos depois de entrarem no carrinho: descarta a linha.
            if ($product === null || ($entry['variation_id'] && $variation === null)) {
                $this->remove($key);

                continue;
            }

            $unitPrice = $variation?->price_override ?? $product->price;
            $lines[] = new CartLine($key, $product, $variation, (int) $entry['quantity'], Money::toCents($unitPrice));
        }

        return $lines;
    }

    /** Cupom da sessão, desde que ainda seja válido para o subtotal atual. */
    private function activeCoupon(int $subtotalCents): ?Coupon
    {
        $id = session(self::COUPON);
        if (! $id) {
            return null;
        }

        $coupon = Coupon::find($id);
        if ($coupon === null || ! $coupon->isValid() || $subtotalCents < $coupon->minValueCents()) {
            $this->removeCoupon();

            return null;
        }

        return $coupon;
    }
}
