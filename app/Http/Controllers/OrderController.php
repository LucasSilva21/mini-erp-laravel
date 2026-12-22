<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Mail\OrderConfirmation;
use App\Services\Cart\CartException;
use App\Services\Cart\CartService;
use App\Services\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Throwable;

class OrderController extends Controller
{
    public function __construct(
        private readonly CartService $cart,
        private readonly CheckoutService $checkout,
    ) {
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        // Totais sempre recalculados no servidor, a partir dos preços do banco.
        $summary = $this->cart->summary();

        if ($summary->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Carrinho vazio.');
        }

        try {
            $order = $this->checkout->placeOrder($summary, $request->customer());
        } catch (CartException $e) {
            return redirect()->route('cart.index')->withInput()->with('error', $e->getMessage());
        }

        $this->cart->clear();

        try {
            Mail::to($order->customer_email)->send(new OrderConfirmation($order));
        } catch (Throwable $e) {
            // O pedido já foi gravado: falha de e-mail não deve parecer falha de compra.
            report($e);

            return redirect()->route('products.index')
                ->with('success', "Pedido #{$order->id} finalizado! Não conseguimos enviar o e-mail de confirmação.");
        }

        return redirect()->route('products.index')->with('success', "Pedido #{$order->id} finalizado com sucesso!");
    }
}
