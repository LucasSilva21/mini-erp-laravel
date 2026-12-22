<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ProductVariation;
use App\Services\Cart\CartException;
use App\Services\Cart\CartLine;
use App\Services\Cart\CartSummary;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class CheckoutService
{
    /**
     * Cria o pedido e baixa o estoque numa única transação: ou grava tudo, ou nada.
     * O estoque é relido com lock, então duas compras simultâneas não vendem a mesma unidade.
     *
     * @param  array{email: string, address: array<string, string>}  $customer
     *
     * @throws CartException quando o estoque deixou de ser suficiente
     */
    public function placeOrder(CartSummary $summary, array $customer): Order
    {
        return DB::transaction(function () use ($summary, $customer) {
            $this->reserveStock($summary);

            $order = Order::create([
                'subtotal' => Money::toDecimal($summary->subtotalCents),
                'freight' => Money::toDecimal($summary->shippingCents),
                'discount' => Money::toDecimal($summary->discountCents),
                'total' => Money::toDecimal($summary->totalCents()),
                'status' => Order::PENDING,
                'coupon_id' => $summary->coupon?->id,
                'customer_email' => $customer['email'],
                'address' => $customer['address'],
            ]);

            foreach ($summary->lines as $line) {
                $order->items()->create([
                    'product_id' => $line->product->id,
                    'product_variation_id' => $line->variation?->id,
                    'name' => $line->name(),
                    'unit_price' => Money::toDecimal($line->unitCents),
                    'quantity' => $line->quantity,
                ]);
            }

            return $order->load('items');
        });
    }

    private function reserveStock(CartSummary $summary): void
    {
        $lines = array_filter($summary->lines, fn (CartLine $line) => $line->variation !== null);
        if ($lines === []) {
            return;
        }

        $variations = ProductVariation::whereIn('id', array_map(fn (CartLine $l) => $l->variation->id, $lines))
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($lines as $line) {
            $variation = $variations->get($line->variation->id);

            if ($variation === null || $variation->stock < $line->quantity) {
                $available = $variation?->stock ?? 0;
                throw new CartException("Estoque insuficiente para {$line->name()}: restam {$available} unidade(s). Ajuste o carrinho.");
            }

            $variation->decrement('stock', $line->quantity);
        }
    }
}
