<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Services\Cart\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    private function addToCart(Product $product, array $data = []): \Illuminate\Testing\TestResponse
    {
        return $this->post(route('cart.add', $product), $data + ['quantity' => 1]);
    }

    private function variationProduct(float $price = 100, int $stock = 5, ?float $override = null): array
    {
        $product = Product::factory()->create(['price' => $price]);
        $variation = ProductVariation::factory()->create([
            'product_id' => $product->id, 'stock' => $stock, 'price_override' => $override,
        ]);

        return [$product, $variation];
    }

    public function test_adiciona_produto_sem_variacao_e_soma_quantidades(): void
    {
        $product = Product::factory()->create(['price' => 30]);

        $this->addToCart($product, ['quantity' => 2])->assertRedirect(route('cart.index'));
        $this->addToCart($product, ['quantity' => 1]);

        $summary = app(CartService::class)->summary();
        $this->assertCount(1, $summary->lines);
        $this->assertSame(3, $summary->lines[0]->quantity);
        $this->assertSame(9000, $summary->subtotalCents);
    }

    public function test_produto_com_variacao_exige_escolher_a_variacao(): void
    {
        [$product] = $this->variationProduct();

        $this->addToCart($product)->assertSessionHas('error', 'Escolha uma variação do produto.');
        $this->assertTrue(app(CartService::class)->summary()->isEmpty());
    }

    public function test_variacao_de_outro_produto_e_rejeitada(): void
    {
        [$product] = $this->variationProduct();
        [, $outra] = $this->variationProduct();

        $this->addToCart($product, ['variation_id' => $outra->id])->assertSessionHas('error');
        $this->assertTrue(app(CartService::class)->summary()->isEmpty());
    }

    public function test_usa_preco_da_variacao_quando_existe(): void
    {
        [$product, $variation] = $this->variationProduct(price: 100, override: 80);

        $this->addToCart($product, ['variation_id' => $variation->id, 'quantity' => 2]);

        $this->assertSame(16000, app(CartService::class)->summary()->subtotalCents);
    }

    public function test_nao_deixa_passar_do_estoque(): void
    {
        [$product, $variation] = $this->variationProduct(stock: 3);

        $this->addToCart($product, ['variation_id' => $variation->id, 'quantity' => 2])->assertSessionMissing('error');
        $this->addToCart($product, ['variation_id' => $variation->id, 'quantity' => 2])
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'Estoque insuficiente'));

        $this->assertSame(2, app(CartService::class)->summary()->lines[0]->quantity);
    }

    public function test_quantidade_invalida_e_rejeitada(): void
    {
        $product = Product::factory()->create();

        foreach (['0', '-5', 'abc', '1.5', '100', ''] as $quantity) {
            $this->addToCart($product, ['quantity' => $quantity])->assertSessionHasErrors('quantity');
        }
        $this->assertTrue(app(CartService::class)->summary()->isEmpty());
    }

    public function test_remove_item(): void
    {
        $product = Product::factory()->create();
        $this->addToCart($product);

        $this->post(route('cart.remove', CartService::lineKey($product->id, null)))->assertRedirect(route('cart.index'));

        $this->assertTrue(app(CartService::class)->summary()->isEmpty());
    }

    public function test_preco_vem_do_banco_e_nao_fica_desatualizado(): void
    {
        $product = Product::factory()->create(['price' => 50]);
        $this->addToCart($product);

        $product->update(['price' => 70]);

        $this->assertSame(7000, app(CartService::class)->summary()->subtotalCents);
    }

    public function test_produto_excluido_sai_do_carrinho(): void
    {
        $product = Product::factory()->create();
        $this->addToCart($product);
        $product->delete();

        $this->assertTrue(app(CartService::class)->summary()->isEmpty());
    }

    public function test_frete_aparece_no_resumo(): void
    {
        $product = Product::factory()->create(['price' => 100]);
        $this->addToCart($product);

        $this->assertSame(1500, app(CartService::class)->summary()->shippingCents);
    }

    public function test_cupom_persiste_na_sessao_e_desconta(): void
    {
        $product = Product::factory()->create(['price' => 100]);
        $this->addToCart($product);
        Coupon::factory()->create(['code' => 'PROMO10', 'discount' => 10, 'min_value' => 50]);

        $this->post(route('cart.coupon.apply'), ['coupon_code' => ' promo10 '])->assertSessionHas('success');

        $summary = app(CartService::class)->summary();
        $this->assertSame(1000, $summary->discountCents);
        $this->assertSame(10000 + 1500 - 1000, $summary->totalCents());
        $this->get(route('cart.index'))->assertOk()->assertSee('PROMO10');
    }

    public function test_cupom_expirado_inexistente_ou_abaixo_do_minimo_e_rejeitado(): void
    {
        $product = Product::factory()->create(['price' => 100]);
        $this->addToCart($product);
        Coupon::factory()->expired()->create(['code' => 'VELHO']);
        Coupon::factory()->create(['code' => 'CARO', 'min_value' => 500]);

        foreach (['VELHO', 'CARO', 'NAOEXISTE'] as $code) {
            $this->post(route('cart.coupon.apply'), ['coupon_code' => $code])->assertSessionHas('error');
        }
        $this->assertSame(0, app(CartService::class)->summary()->discountCents);
    }

    public function test_cupom_vencendo_hoje_ainda_funciona(): void
    {
        $this->addToCart(Product::factory()->create(['price' => 100]));
        Coupon::factory()->create(['code' => 'HOJE', 'expires_at' => now()->toDateString()]);

        $this->post(route('cart.coupon.apply'), ['coupon_code' => 'HOJE'])->assertSessionHas('success');
    }

    public function test_cupom_cai_se_o_subtotal_ficar_abaixo_do_minimo(): void
    {
        $a = Product::factory()->create(['price' => 100]);
        $b = Product::factory()->create(['price' => 100]);
        $this->addToCart($a);
        $this->addToCart($b);
        Coupon::factory()->create(['code' => 'MIN150', 'min_value' => 150]);
        $this->post(route('cart.coupon.apply'), ['coupon_code' => 'MIN150']);
        $this->assertSame(1000, app(CartService::class)->summary()->discountCents);

        $this->post(route('cart.remove', CartService::lineKey($b->id, null)));

        $this->assertSame(0, app(CartService::class)->summary()->discountCents);
    }

    public function test_desconto_maior_que_o_subtotal_nao_gera_total_negativo(): void
    {
        $this->addToCart(Product::factory()->create(['price' => 20]));
        Coupon::factory()->create(['code' => 'GIGANTE', 'discount' => 500]);
        $this->post(route('cart.coupon.apply'), ['coupon_code' => 'GIGANTE']);

        $summary = app(CartService::class)->summary();
        $this->assertSame(2000, $summary->discountCents);
        $this->assertSame(2000, $summary->totalCents()); // só o frete
    }

    public function test_remover_cupom(): void
    {
        $this->addToCart(Product::factory()->create(['price' => 100]));
        Coupon::factory()->create(['code' => 'PROMO']);
        $this->post(route('cart.coupon.apply'), ['coupon_code' => 'PROMO']);

        $this->post(route('cart.coupon.remove'))->assertRedirect(route('cart.index'));

        $this->assertNull(app(CartService::class)->summary()->coupon);
    }

    public function test_pagina_do_carrinho_vazio(): void
    {
        $this->get(route('cart.index'))->assertOk()->assertSee('Seu carrinho está vazio');
    }
}
