<?php

namespace App\Http\Requests;

use App\Services\Cart\CartService;
use Illuminate\Foundation\Http\FormRequest;

class AddToCartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:1', 'max:'.CartService::MAX_QUANTITY],
            'variation_id' => ['nullable', 'integer', 'exists:product_variations,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'quantity.*' => 'Informe uma quantidade inteira entre 1 e '.CartService::MAX_QUANTITY.'.',
            'variation_id.*' => 'Variação inválida.',
        ];
    }
}
