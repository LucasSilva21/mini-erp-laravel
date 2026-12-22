<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddToCartRequest;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Services\Cart\CartException;
use App\Services\Cart\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cart)
    {
    }

    public function index(): View
    {
        return view('cart.index', ['summary' => $this->cart->summary()]);
    }

    public function add(AddToCartRequest $request, Product $product): RedirectResponse
    {
        $variation = $request->filled('variation_id')
            ? ProductVariation::find($request->integer('variation_id'))
            : null;

        try {
            $this->cart->add($product, $variation, $request->integer('quantity'));
        } catch (CartException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('cart.index')->with('success', 'Produto adicionado ao carrinho.');
    }

    public function remove(string $key): RedirectResponse
    {
        $this->cart->remove($key);

        return redirect()->route('cart.index')->with('success', 'Produto removido do carrinho.');
    }

    public function applyCoupon(Request $request): RedirectResponse
    {
        $data = $request->validate(['coupon_code' => ['required', 'string', 'max:50']]);

        try {
            $this->cart->applyCoupon($data['coupon_code']);
        } catch (CartException $e) {
            return redirect()->route('cart.index')->with('error', $e->getMessage());
        }

        return redirect()->route('cart.index')->with('success', 'Cupom aplicado.');
    }

    public function removeCoupon(): RedirectResponse
    {
        $this->cart->removeCoupon();

        return redirect()->route('cart.index')->with('success', 'Cupom removido.');
    }
}
