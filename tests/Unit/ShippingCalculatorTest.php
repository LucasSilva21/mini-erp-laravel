<?php

namespace Tests\Unit;

use App\Services\ShippingCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ShippingCalculatorTest extends TestCase
{
    #[DataProvider('faixas')]
    public function test_frete_por_faixa_de_subtotal(int $subtotalCents, int $freteEsperado): void
    {
        $this->assertSame($freteEsperado, ShippingCalculator::forSubtotal($subtotalCents));
    }

    public static function faixas(): array
    {
        return [
            'carrinho vazio não paga frete' => [0, 0],
            'abaixo de 52,00' => [5199, 2000],
            'exatamente 52,00' => [5200, 1500],
            'meio da faixa reduzida' => [10000, 1500],
            'exatamente 166,59' => [16659, 1500],
            'logo acima de 166,59 volta ao padrão' => [16660, 2000],
            'exatamente 200,00 ainda paga' => [20000, 2000],
            'acima de 200,00 é grátis' => [20001, 0],
            'valor alto' => [1000000, 0],
        ];
    }
}
