<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_cria_produto_com_varias_variacoes(): void
    {
        $this->post(route('products.store'), [
            'name' => 'Camiseta',
            'price' => '59.90',
            'variations' => [
                ['variation_name' => 'P', 'stock' => 3, 'price_override' => ''],
                ['variation_name' => 'M', 'stock' => 5, 'price_override' => '64.90'], // segunda variação (bug do form)
            ],
        ])->assertRedirect(route('products.index'))->assertSessionHas('success');

        $product = Product::with('variations')->sole();
        $this->assertCount(2, $product->variations);
        $this->assertEquals(64.90, $product->variations->firstWhere('variation_name', 'M')->price_override);
        $this->assertNull($product->variations->firstWhere('variation_name', 'P')->price_override);
    }

    public function test_cria_produto_sem_variacoes(): void
    {
        $this->post(route('products.store'), ['name' => 'Caneca', 'price' => 20])->assertSessionHasNoErrors();

        $this->assertSame(0, Product::sole()->variations()->count());
    }

    public function test_validacao_do_cadastro_nao_grava_nada(): void
    {
        $invalidos = [
            ['name' => '', 'price' => 10],
            ['name' => 'X', 'price' => -1],
            ['name' => 'X', 'price' => 'abc'],
            ['name' => 'X', 'price' => 10, 'variations' => [['variation_name' => '', 'stock' => 1]]],
            ['name' => 'X', 'price' => 10, 'variations' => [['variation_name' => 'P', 'stock' => -2]]],
            ['name' => 'X', 'price' => 10, 'variations' => [['variation_name' => 'P', 'stock' => 1.5]]],
            ['name' => 'X', 'price' => 10, 'variations' => [['variation_name' => 'P', 'stock' => 1, 'price_override' => 'x']]],
        ];

        foreach ($invalidos as $payload) {
            $this->post(route('products.store'), $payload)->assertSessionHasErrors();
        }
        $this->assertSame(0, Product::count());
    }

    public function test_linha_de_variacao_em_branco_e_ignorada(): void
    {
        $this->post(route('products.store'), [
            'name' => 'Boné', 'price' => 30,
            'variations' => [['variation_name' => '', 'stock' => '', 'price_override' => '']],
        ])->assertSessionHasNoErrors();

        $this->assertSame(0, ProductVariation::count());
    }

    public function test_atualizar_sem_enviar_variacoes_nao_quebra(): void
    {
        // Antes: foreach sobre null => erro 500.
        $product = Product::factory()->create(['name' => 'Antigo', 'price' => 10]);

        $this->put(route('products.update', $product), ['name' => 'Novo', 'price' => 12])
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('success');

        $this->assertSame('Novo', $product->fresh()->name);
    }

    public function test_atualiza_variacao_existente_e_adiciona_nova(): void
    {
        $product = Product::factory()->create();
        $variation = ProductVariation::factory()->create(['product_id' => $product->id, 'variation_name' => 'P', 'stock' => 1]);

        $this->put(route('products.update', $product), [
            'name' => $product->name, 'price' => $product->price,
            'variations' => [
                ['id' => $variation->id, 'variation_name' => 'Pequena', 'stock' => 9, 'price_override' => ''],
                ['variation_name' => 'Grande', 'stock' => 4, 'price_override' => '99.00'],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertSame('Pequena', $variation->fresh()->variation_name);
        $this->assertSame(9, $variation->fresh()->stock);
        $this->assertSame(2, $product->variations()->count());
        $this->assertDatabaseHas('product_variations', ['product_id' => $product->id, 'variation_name' => 'Grande', 'stock' => 4]);
    }

    public function test_nao_e_possivel_mover_variacao_para_outro_produto_por_mass_assignment(): void
    {
        $meu = Product::factory()->create();
        $outro = Product::factory()->create();
        $variation = ProductVariation::factory()->create(['product_id' => $meu->id]);

        $this->put(route('products.update', $meu), [
            'name' => $meu->name, 'price' => $meu->price,
            'variations' => [['id' => $variation->id, 'product_id' => $outro->id, 'variation_name' => 'X', 'stock' => 1]],
        ])->assertSessionHasNoErrors();

        $this->assertSame($meu->id, $variation->fresh()->product_id);
    }

    public function test_nao_edita_variacao_de_outro_produto(): void
    {
        $meu = Product::factory()->create();
        $variacaoAlheia = ProductVariation::factory()->create(['variation_name' => 'Original']);

        $this->put(route('products.update', $meu), [
            'name' => $meu->name, 'price' => $meu->price,
            'variations' => [['id' => $variacaoAlheia->id, 'variation_name' => 'Hackeada', 'stock' => 1]],
        ])->assertSessionHasErrors('variations.0.id');

        $this->assertSame('Original', $variacaoAlheia->fresh()->variation_name);
    }

    public function test_erro_de_validacao_na_edicao_nao_expoe_dados_nem_grava(): void
    {
        $product = Product::factory()->create(['name' => 'Intacto']);

        $this->put(route('products.update', $product), ['name' => '', 'price' => 10])
            ->assertSessionHasErrors('name');

        $this->assertSame('Intacto', $product->fresh()->name);
    }

    public function test_exclui_produto_e_variacoes_em_cascata(): void
    {
        $product = Product::factory()->create();
        ProductVariation::factory()->create(['product_id' => $product->id]);

        $this->delete(route('products.destroy', $product))->assertRedirect(route('products.index'));

        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('product_variations', 0);
    }

    public function test_telas_de_criar_e_editar_renderizam(): void
    {
        $product = Product::factory()->create();
        ProductVariation::factory()->create(['product_id' => $product->id]);

        $this->get(route('products.create'))->assertOk()->assertSee('variations[0][variation_name]', false);
        $this->get(route('products.edit', $product))->assertOk()->assertSee('Nova variação');
    }

    public function test_listagem_e_paginada_e_mostra_variacoes(): void
    {
        Product::factory()->count(12)->create();
        $product = Product::factory()->create(['name' => 'AAA primeiro']);
        ProductVariation::factory()->create(['product_id' => $product->id, 'variation_name' => 'Verde', 'stock' => 7]);

        $page1 = $this->get(route('products.index'))->assertOk();
        $page1->assertSee('AAA primeiro')->assertSee('Verde')->assertSee('page=2', false);
        $this->assertCount(10, $page1->viewData('products')->items());

        $this->assertCount(3, $this->get(route('products.index', ['page' => 2]))->viewData('products')->items());
    }
}
