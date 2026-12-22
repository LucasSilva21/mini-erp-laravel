<?php

namespace Tests\Feature;

use App\Mail\OrderConfirmation;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Services\Cart\CartService;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function customer(array $overrides = []): array
    {
        return $overrides + [
            'email' => 'cliente@example.com',
            'cep' => '01001-000',
            'rua' => 'Praça da Sé',
            'numero' => '100',
            'bairro' => 'Sé',
            'cidade' => 'São Paulo',
            'uf' => 'sp',
        ];
    }

    /** @return array{0: Product, 1: ProductVariation} */
    private function cartWithVariation(int $stock = 5, int $quantity = 2, float $price = 100): array
    {
        $product = Product::factory()->create(['name' => 'Camiseta', 'price' => $price]);
        $variation = ProductVariation::factory()->create([
            'product_id' => $product->id, 'variation_name' => 'Azul', 'stock' => $stock,
        ]);
        $this->post(route('cart.add', $product), ['variation_id' => $variation->id, 'quantity' => $quantity])
            ->assertSessionMissing('error');

        return [$product, $variation];
    }

    public function test_finaliza_pedido_grava_itens_baixa_estoque_e_limpa_o_carrinho(): void
    {
        Mail::fake();
        [$product, $variation] = $this->cartWithVariation(stock: 5, quantity: 2); // subtotal 200,00 -> frete 20,00
        Coupon::factory()->create(['code' => 'PROMO10', 'discount' => 10]);
        $this->post(route('cart.coupon.apply'), ['coupon_code' => 'promo10']);

        $this->post(route('orders.store'), $this->customer())
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('success');

        $order = Order::with('items')->sole();
        $this->assertEquals(200.00, $order->subtotal);
        $this->assertEquals(20.00, $order->freight);
        $this->assertEquals(10.00, $order->discount);
        $this->assertEquals(210.00, $order->total);
        $this->assertSame(Order::PENDING, $order->status);
        $this->assertSame(Coupon::first()->id, $order->coupon_id);
        $this->assertSame('cliente@example.com', $order->customer_email);
        $this->assertSame('SP', $order->address['uf']);
        $this->assertSame('01001-000', $order->address['cep']);

        $item = $order->items->sole();
        $this->assertSame('Camiseta - Azul', $item->name);
        $this->assertSame(2, $item->quantity);
        $this->assertEquals(100.00, $item->unit_price);

        $this->assertSame(3, $variation->fresh()->stock);
        $this->assertTrue(app(CartService::class)->summary()->isEmpty());
        Mail::assertQueued(OrderConfirmation::class, fn ($mail) => $mail->hasTo('cliente@example.com'));
    }

    public function test_pedido_sem_cupom_nao_tem_desconto(): void
    {
        Mail::fake();
        $this->cartWithVariation(quantity: 1, price: 100); // frete 15

        $this->post(route('orders.store'), $this->customer());

        $order = Order::sole();
        $this->assertNull($order->coupon_id);
        $this->assertEquals(0, $order->discount);
        $this->assertEquals(115.00, $order->total);
    }

    public function test_dados_do_cliente_sao_validados_e_nada_e_gravado(): void
    {
        Mail::fake();
        [, $variation] = $this->cartWithVariation();

        $invalidos = [
            ['email' => 'nao-e-email'],
            ['email' => ''],
            ['cep' => '123'],
            ['rua' => ''],
            ['numero' => ''],
            ['uf' => 'XX'],
            ['cidade' => str_repeat('a', 200)],
        ];

        foreach ($invalidos as $campo) {
            $this->post(route('orders.store'), $this->customer($campo))
                ->assertSessionHasErrors(array_key_first($campo));
        }

        $this->assertSame(0, Order::count());
        $this->assertSame(5, $variation->fresh()->stock);
        $this->assertFalse(app(CartService::class)->summary()->isEmpty());
        Mail::assertNothingQueued();
    }

    public function test_carrinho_vazio_nao_gera_pedido(): void
    {
        $this->post(route('orders.store'), $this->customer())
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error', 'Carrinho vazio.');

        $this->assertSame(0, Order::count());
    }

    public function test_estoque_que_acabou_depois_de_adicionar_ao_carrinho_barra_o_pedido(): void
    {
        Mail::fake();
        [, $variation] = $this->cartWithVariation(stock: 5, quantity: 3);
        $variation->update(['stock' => 1]); // outro cliente comprou nesse meio-tempo

        $this->post(route('orders.store'), $this->customer())
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'Estoque insuficiente'));

        $this->assertSame(0, Order::count());
        $this->assertSame(1, $variation->fresh()->stock);
        $this->assertFalse(app(CartService::class)->summary()->isEmpty());
    }

    public function test_falha_em_um_item_desfaz_a_baixa_dos_outros(): void
    {
        Mail::fake();
        [, $ok] = $this->cartWithVariation(stock: 5, quantity: 2);
        [, $ruim] = $this->cartWithVariation(stock: 5, quantity: 2);
        $ruim->update(['stock' => 0]);

        $this->post(route('orders.store'), $this->customer())->assertSessionHas('error');

        $this->assertSame(5, $ok->fresh()->stock, 'a transação deve desfazer a baixa do item que estava ok');
        $this->assertSame(0, Order::count());
    }

    public function test_cupom_expirado_antes_do_checkout_nao_desconta(): void
    {
        Mail::fake();
        $this->cartWithVariation(quantity: 2);
        $coupon = Coupon::factory()->create(['code' => 'PROMO', 'discount' => 10]);
        $this->post(route('cart.coupon.apply'), ['coupon_code' => 'PROMO']);
        $coupon->update(['expires_at' => now()->subDay()->toDateString()]);

        $this->post(route('orders.store'), $this->customer());

        $order = Order::sole();
        $this->assertNull($order->coupon_id);
        $this->assertEquals(0, $order->discount);
        $this->assertEquals(220.00, $order->total);
    }

    public function test_valores_enviados_pelo_cliente_sao_ignorados(): void
    {
        Mail::fake();
        $this->cartWithVariation(quantity: 2);

        $this->post(route('orders.store'), $this->customer(['total' => 0.01, 'subtotal' => 0.01, 'freight' => 0, 'status' => 'paid']));

        $order = Order::sole();
        $this->assertEquals(220.00, $order->total);
        $this->assertSame(Order::PENDING, $order->status);
    }

    public function test_falha_no_envio_do_email_nao_perde_o_pedido(): void
    {
        $this->cartWithVariation();
        Mail::shouldReceive('to')->once()->andThrow(new Exception('SMTP fora do ar'));

        $this->post(route('orders.store'), $this->customer())
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'e-mail'));

        $this->assertSame(1, Order::count());
        $this->assertTrue(app(CartService::class)->summary()->isEmpty());
    }

    public function test_produto_sem_variacao_nao_controla_estoque(): void
    {
        Mail::fake();
        $product = Product::factory()->create(['price' => 100]);
        $this->post(route('cart.add', $product), ['quantity' => 1]);

        $this->post(route('orders.store'), $this->customer())->assertSessionHas('success');

        $item = Order::sole()->items->sole();
        $this->assertNull($item->product_variation_id);
        $this->assertSame($product->id, $item->product_id);
    }
}
