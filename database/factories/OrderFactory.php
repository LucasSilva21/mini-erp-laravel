<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Order> */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'subtotal' => 100,
            'freight' => 15,
            'discount' => 0,
            'total' => 115,
            'status' => Order::PENDING,
            'customer_email' => fake()->safeEmail(),
            'address' => ['cep' => '01001-000', 'rua' => 'Praça da Sé', 'numero' => '1', 'bairro' => 'Sé', 'cidade' => 'São Paulo', 'uf' => 'SP'],
        ];
    }
}
