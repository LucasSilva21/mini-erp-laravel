<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_rotas_administrativas_exigem_login(): void
    {
        $product = Product::factory()->create();
        $coupon = Coupon::factory()->create();

        $protegidas = [
            ['get', route('products.create')],
            ['post', route('products.store')],
            ['get', route('products.edit', $product)],
            ['put', route('products.update', $product)],
            ['delete', route('products.destroy', $product)],
            ['get', route('coupons.index')],
            ['get', route('coupons.create')],
            ['post', route('coupons.store')],
            ['get', route('coupons.edit', $coupon)],
            ['put', route('coupons.update', $coupon)],
            ['delete', route('coupons.destroy', $coupon)],
        ];

        foreach ($protegidas as [$method, $url]) {
            $this->{$method}($url)->assertRedirect(route('login'));
        }
        $this->assertDatabaseHas('products', ['id' => $product->id]);
        $this->assertDatabaseHas('coupons', ['id' => $coupon->id]);
    }

    public function test_vitrine_e_carrinho_sao_publicos(): void
    {
        $this->get('/')->assertOk();
        $this->get(route('products.index'))->assertOk();
        $this->get(route('cart.index'))->assertOk();
    }

    public function test_visitante_nao_ve_botoes_de_administracao(): void
    {
        Product::factory()->create();

        $this->get(route('products.index'))
            ->assertOk()
            ->assertDontSee('Novo Produto')
            ->assertDontSee('Excluir')
            ->assertSee('Entrar');
    }

    public function test_login_com_credenciais_corretas(): void
    {
        $user = User::factory()->create(['password' => bcrypt('senha-forte-123')]);

        $this->post('/login', ['email' => $user->email, 'password' => 'senha-forte-123'])
            ->assertRedirect(route('products.index'));

        $this->assertAuthenticatedAs($user);
        $this->get(route('coupons.index'))->assertOk();
        $this->get(route('products.index'))->assertSee('Novo Produto')->assertSee('Sair');
    }

    public function test_login_redireciona_para_a_pagina_pretendida(): void
    {
        $user = User::factory()->create(['password' => bcrypt('senha-forte-123')]);

        $this->get(route('coupons.index'))->assertRedirect(route('login'));
        $this->post('/login', ['email' => $user->email, 'password' => 'senha-forte-123'])
            ->assertRedirect(route('coupons.index'));
    }

    public function test_login_com_senha_errada(): void
    {
        $user = User::factory()->create(['password' => bcrypt('senha-forte-123')]);

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'errada'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_tem_limite_de_tentativas(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'x@example.com', 'password' => 'errada'])->assertSessionHasErrors();
        }

        $this->post('/login', ['email' => 'x@example.com', 'password' => 'errada'])->assertStatus(429);
    }

    public function test_logout(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect(route('home'));

        $this->assertGuest();
        $this->get(route('coupons.index'))->assertRedirect(route('login'));
    }

    public function test_usuario_logado_nao_ve_a_tela_de_login(): void
    {
        $this->actingAs(User::factory()->create())->get('/login')->assertRedirect(route('products.index'));
    }
}
