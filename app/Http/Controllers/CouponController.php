<?php

namespace App\Http\Controllers;

use App\Http\Requests\CouponRequest;
use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function index(): View
    {
        $coupons = Coupon::orderByDesc('expires_at')->orderBy('code')->paginate(15);

        return view('coupons.index', compact('coupons'));
    }

    public function create(): View
    {
        return view('coupons.create');
    }

    public function store(CouponRequest $request): RedirectResponse
    {
        Coupon::create($request->validated());

        return redirect()->route('coupons.index')->with('success', 'Cupom criado com sucesso.');
    }

    public function edit(Coupon $coupon): View
    {
        return view('coupons.edit', compact('coupon'));
    }

    public function update(CouponRequest $request, Coupon $coupon): RedirectResponse
    {
        $coupon->update($request->validated());

        return redirect()->route('coupons.index')->with('success', 'Cupom atualizado.');
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $coupon->delete();

        return redirect()->route('coupons.index')->with('success', 'Cupom excluído.');
    }
}
