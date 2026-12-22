<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public const UFS = [
        'AC', 'AL', 'AM', 'AP', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MG', 'MS', 'MT', 'PA', 'PB', 'PE', 'PI',
        'PR', 'RJ', 'RN', 'RO', 'RR', 'RS', 'SC', 'SE', 'SP', 'TO',
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['uf' => strtoupper(trim((string) $this->input('uf')))]);
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email:rfc', 'max:255'],
            'cep' => ['required', 'regex:/^\d{5}-?\d{3}$/'],
            'rua' => ['required', 'string', 'max:255'],
            'numero' => ['required', 'string', 'max:20'],
            'bairro' => ['required', 'string', 'max:120'],
            'cidade' => ['required', 'string', 'max:120'],
            'uf' => ['required', 'in:'.implode(',', self::UFS)],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'O campo :attribute é obrigatório.',
            'email.email' => 'Informe um e-mail válido.',
            'cep.regex' => 'CEP inválido (use 00000-000).',
            'uf.in' => 'UF inválida.',
            'max' => 'O campo :attribute excede :max caracteres.',
        ];
    }

    /** @return array{email: string, address: array<string, string>} */
    public function customer(): array
    {
        $data = $this->validated();

        return [
            'email' => $data['email'],
            'address' => [
                'cep' => preg_replace('/(\d{5})-?(\d{3})/', '$1-$2', $data['cep']),
                'rua' => trim($data['rua']),
                'numero' => trim($data['numero']),
                'bairro' => trim($data['bairro']),
                'cidade' => trim($data['cidade']),
                'uf' => $data['uf'],
            ],
        ];
    }
}
