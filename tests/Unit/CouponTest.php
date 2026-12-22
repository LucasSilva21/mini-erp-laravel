<?php

namespace Tests\Unit;

use App\Models\Coupon;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CouponTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function coupon(string $expiresAt, float $discount = 10, float $min = 0): Coupon
    {
        return new Coupon(['code' => 'x', 'discount' => $discount, 'min_value' => $min, 'expires_at' => $expiresAt]);
    }

    public function test_cupom_vale_durante_todo_o_ultimo_dia(): void
    {
        $coupon = $this->coupon('2026-03-10');

        Carbon::setTestNow('2026-03-10 23:59:00');
        $this->assertTrue($coupon->isValid(), 'ainda vale no último dia (regressão: expirava à 00:00)');

        Carbon::setTestNow('2026-03-11 00:00:01');
        $this->assertFalse($coupon->isValid());
    }

    public function test_cupom_futuro_e_valido(): void
    {
        Carbon::setTestNow('2026-03-01');
        $this->assertTrue($this->coupon('2026-12-31')->isValid());
    }

    public function test_desconto_nunca_passa_do_subtotal(): void
    {
        $coupon = $this->coupon('2099-01-01', discount: 50);

        $this->assertSame(5000, $coupon->discountCentsFor(10000));
        $this->assertSame(3000, $coupon->discountCentsFor(3000));
        $this->assertSame(0, $coupon->discountCentsFor(0));
    }

    public function test_codigo_e_normalizado(): void
    {
        $this->assertSame('PROMO10', (new Coupon(['code' => '  promo10 ']))->code);
        $this->assertSame('PROMO10', Coupon::normalizeCode(' promo10'));
    }

    public function test_valor_minimo_em_centavos(): void
    {
        $this->assertSame(9990, $this->coupon('2099-01-01', min: 99.9)->minValueCents());
    }
}
