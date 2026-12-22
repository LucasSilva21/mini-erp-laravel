<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CouponCrudTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return $overrides + ['code' => 'natal10', 'discount' => 10, 'min_value' => 50, 'expires_at' => now()->addWeek()->toDateString()];
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_cria_cupom_com_codigo_em_maiusculas(): void
    {
        $this->post(route('coupons.store'), $this->payload(['code' => ' natal10 ']))
            ->assertRedirect(route('coupons.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('coupons', ['code' => 'NATAL10', 'discount' => 10]);
    }

    public function test_codigo_duplicado_e_rejeitado_ignorando_maiusculas(): void
    {
        Coupon::factory()->create(['code' => 'NATAL10']);

        $this->post(route('coupons.store'), $this->payload(['code' => 'natal10']))->assertSessionHasErrors('code');
        $this->assertSame(1, Coupon::count());
    }

    public function test_validacoes(): void
    {
        $invalidos = [
            ['code' => ''],
            ['discount' => 0],
            ['discount' => -5],
            ['discount' => 'abc'],
            ['min_value' => -1],
            ['expires_at' => 'ontem'],
            ['expires_at' => now()->subDay()->toDateString()],
        ];

        foreach ($invalidos as $campo) {
            $this->post(route('coupons.store'), $this->payload($campo))->assertSessionHasErrors(array_key_first($campo));
        }
        $this->assertSame(0, Coupon::count());
    }

    public function test_cupom_pode_vencer_hoje(): void
    {
        $this->post(route('coupons.store'), $this->payload(['expires_at' => now()->toDateString()]))->assertSessionHasNoErrors();
    }

    public function test_atualiza_mantendo_o_proprio_codigo(): void
    {
        $coupon = Coupon::factory()->create(['code' => 'UNICO', 'discount' => 5]);

        $this->put(route('coupons.update', $coupon), $this->payload(['code' => 'unico', 'discount' => 25]))
            ->assertSessionHasNoErrors();

        $this->assertEquals(25, $coupon->fresh()->discount);
    }

    public function test_nao_atualiza_para_o_codigo_de_outro_cupom(): void
    {
        Coupon::factory()->create(['code' => 'OUTRO']);
        $coupon = Coupon::factory()->create(['code' => 'MEU']);

        $this->put(route('coupons.update', $coupon), $this->payload(['code' => 'outro']))->assertSessionHasErrors('code');
    }

    public function test_lista_marca_cupom_expirado_e_exclui(): void
    {
        $velho = Coupon::factory()->expired()->create(['code' => 'VELHO']);
        Coupon::factory()->create(['code' => 'NOVO']);

        $this->get(route('coupons.index'))->assertOk()->assertSee('VELHO')->assertSee('NOVO')->assertSee('expirado');

        $this->delete(route('coupons.destroy', $velho))->assertRedirect(route('coupons.index'));
        $this->assertDatabaseMissing('coupons', ['code' => 'VELHO']);
    }

    public function test_telas_de_formulario(): void
    {
        $this->get(route('coupons.create'))->assertOk();
        $this->get(route('coupons.edit', Coupon::factory()->create()))->assertOk();
    }
}
