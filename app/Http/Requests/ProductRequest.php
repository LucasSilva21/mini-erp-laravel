<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Linhas de variação totalmente em branco (ex.: a "nova variação" do form de edição) são ignoradas. */
    protected function prepareForValidation(): void
    {
        $variations = collect($this->input('variations', []))
            ->filter(fn ($v) => is_array($v))
            ->filter(fn (array $v) => ! empty($v['id'])
                || trim((string) ($v['variation_name'] ?? '')) !== ''
                || trim((string) ($v['stock'] ?? '')) !== ''
                || trim((string) ($v['price_override'] ?? '')) !== '')
            ->values()
            ->all();

        $this->merge(['variations' => $variations]);
    }

    public function rules(): array
    {
        /** @var Product|null $product */
        $product = $this->route('product');

        return [
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'variations' => ['array'],
            // só aceita ids de variações deste produto
            'variations.*.id' => ['nullable', 'integer', Rule::exists('product_variations', 'id')->where('product_id', $product?->id ?? 0)],
            'variations.*.variation_name' => ['required', 'string', 'max:255'],
            'variations.*.stock' => ['required', 'integer', 'min:0'],
            'variations.*.price_override' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
        ];
    }

    public function attributes(): array
    {
        return [
            'variations.*.variation_name' => 'nome da variação',
            'variations.*.stock' => 'estoque',
            'variations.*.price_override' => 'preço da variação',
            'variations.*.id' => 'variação',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'O campo :attribute é obrigatório.',
            'numeric' => 'O campo :attribute deve ser numérico.',
            'integer' => 'O campo :attribute deve ser um número inteiro.',
            'min' => 'O campo :attribute não pode ser negativo.',
            'variations.*.id.exists' => 'Variação não pertence a este produto.',
        ];
    }
}
