<?php

namespace App\Http\Requests;

use App\Models\Coupon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => Coupon::normalizeCode($this->input('code'))]);
        }
    }

    public function rules(): array
    {
        /** @var Coupon|null $coupon */
        $coupon = $this->route('coupon');

        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('coupons', 'code')->ignore($coupon?->id)],
            'discount' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'min_value' => ['required', 'numeric', 'min:0', 'max:999999'],
            // cupom novo não pode nascer vencido; ao editar um já vencido, a data antiga é aceita
            'expires_at' => ['required', 'date', $coupon ? 'date' : 'after_or_equal:today'],
        ];
    }

    public function attributes(): array
    {
        return ['code' => 'código', 'discount' => 'desconto', 'min_value' => 'valor mínimo', 'expires_at' => 'validade'];
    }

    public function messages(): array
    {
        return [
            'required' => 'O campo :attribute é obrigatório.',
            'code.unique' => 'Já existe um cupom com esse código.',
            'discount.gt' => 'O desconto deve ser maior que zero.',
            'min_value.min' => 'O valor mínimo não pode ser negativo.',
            'expires_at.after_or_equal' => 'A validade não pode estar no passado.',
        ];
    }
}
