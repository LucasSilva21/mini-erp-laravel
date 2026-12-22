<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductController extends Controller
{
    private const VARIATION_FIELDS = ['variation_name', 'stock', 'price_override'];

    public function index(): View
    {
        $products = Product::with('variations')->orderBy('name')->paginate(10);

        return view('products.index', compact('products'));
    }

    public function create(): View
    {
        return view('products.create');
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            $product = Product::create(Arr::only($data, ['name', 'price']));

            foreach ($data['variations'] ?? [] as $variation) {
                $product->variations()->create(Arr::only($variation, self::VARIATION_FIELDS));
            }
        });

        return redirect()->route('products.index')->with('success', 'Produto criado com sucesso!');
    }

    public function edit(Product $product): View
    {
        $product->load('variations');

        return view('products.edit', compact('product'));
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $product) {
            $product->update(Arr::only($data, ['name', 'price']));

            foreach ($data['variations'] ?? [] as $variation) {
                // Só os campos permitidos: product_id/id vindos do formulário nunca são aplicados.
                $fields = Arr::only($variation, self::VARIATION_FIELDS);

                if (! empty($variation['id'])) {
                    $product->variations()->findOrFail($variation['id'])->update($fields);
                } else {
                    $product->variations()->create($fields);
                }
            }
        });

        return redirect()->route('products.index')->with('success', 'Produto atualizado com sucesso!');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('products.index')->with('success', 'Produto excluído com sucesso!');
    }
}
