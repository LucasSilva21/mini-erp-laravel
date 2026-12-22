<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class OrderWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'segredo-de-teste';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.orders_webhook.secret' => self::SECRET]);
    }

    private function webhook(array|string $payload, ?string $signature = 'auto'): TestResponse
    {
        $body = is_array($payload) ? json_encode($payload) : $payload;
        $server = ['CONTENT_TYPE' => 'application/json'];
        if ($signature === 'auto') {
            $signature = hash_hmac('sha256', $body, self::SECRET);
        }
        if ($signature !== null) {
            $server['HTTP_X_SIGNATURE'] = $signature;
        }

        return $this->call('POST', '/api/webhook/pedidos', [], [], [], $server, $body);
    }

    /** Pedido com 2 unidades de uma variação; o estoque restante é 3. */
    private function orderWithStock(): array
    {
        $variation = ProductVariation::factory()->create(['product_id' => Product::factory(), 'stock' => 3]);
        $order = Order::factory()->create();
        $order->items()->create([
            'product_id' => $variation->product_id, 'product_variation_id' => $variation->id,
            'name' => 'Item', 'unit_price' => 50, 'quantity' => 2,
        ]);

        return [$order, $variation];
    }

    public function test_sem_assinatura_ou_com_assinatura_errada_e_negado(): void
    {
        $order = Order::factory()->create();
        $payload = ['id' => $order->id, 'status' => 'paid'];

        $this->webhook($payload, null)->assertStatus(401);
        $this->webhook($payload, 'abc123')->assertStatus(401);
        $this->webhook($payload, hash_hmac('sha256', json_encode($payload), 'outro-segredo'))->assertStatus(401);
        $this->assertSame(Order::PENDING, $order->fresh()->status);
    }

    public function test_assinatura_de_outro_corpo_nao_vale(): void
    {
        $order = Order::factory()->create();
        $assinaturaDoPagamento = hash_hmac('sha256', json_encode(['id' => $order->id, 'status' => 'paid']), self::SECRET);

        $this->webhook(['id' => $order->id, 'status' => 'canceled'], $assinaturaDoPagamento)->assertStatus(401);
    }

    public function test_sem_segredo_configurado_a_rota_fica_fechada(): void
    {
        config(['services.orders_webhook.secret' => null]);
        $order = Order::factory()->create();

        $this->webhook(['id' => $order->id, 'status' => 'paid'], 'qualquer')->assertStatus(503);
    }

    public function test_assinatura_valida_atualiza_o_status(): void
    {
        $order = Order::factory()->create();

        $this->webhook(['id' => $order->id, 'status' => 'paid'])
            ->assertOk()
            ->assertJson(['status' => 'paid']);

        $this->assertSame(Order::PAID, $order->fresh()->status);
    }

    public function test_aceita_prefixo_sha256_no_cabecalho(): void
    {
        $order = Order::factory()->create();
        $payload = json_encode(['id' => $order->id, 'status' => 'shipped']);

        $this->webhook($payload, 'sha256='.hash_hmac('sha256', $payload, self::SECRET))->assertOk();
    }

    public function test_payload_invalido_retorna_422_em_json(): void
    {
        $order = Order::factory()->create();

        $this->webhook(['id' => $order->id, 'status' => 'qualquer-coisa'])->assertStatus(422)->assertJsonValidationErrors('status');
        $this->webhook(['id' => 99999, 'status' => 'paid'])->assertStatus(422)->assertJsonValidationErrors('id');
        $this->webhook(['status' => 'paid'])->assertStatus(422)->assertJsonValidationErrors('id');
        $this->webhook('isto não é json')->assertStatus(422);
    }

    public function test_cancelar_mantem_o_pedido_e_devolve_o_estoque(): void
    {
        [$order, $variation] = $this->orderWithStock();

        $this->webhook(['id' => $order->id, 'status' => 'cancelado'])->assertOk()->assertJson(['status' => 'canceled']);

        $this->assertSame(Order::CANCELED, $order->fresh()->status, 'o pedido não pode mais ser apagado');
        $this->assertSame(5, $variation->fresh()->stock);
    }

    public function test_cancelar_duas_vezes_nao_devolve_estoque_em_dobro(): void
    {
        [$order, $variation] = $this->orderWithStock();

        $this->webhook(['id' => $order->id, 'status' => 'canceled'])->assertOk();
        $this->webhook(['id' => $order->id, 'status' => 'canceled'])->assertOk();

        $this->assertSame(5, $variation->fresh()->stock);
    }

    public function test_pedido_cancelado_nao_volta_a_ser_pago(): void
    {
        [$order] = $this->orderWithStock();
        $this->webhook(['id' => $order->id, 'status' => 'canceled']);

        $this->webhook(['id' => $order->id, 'status' => 'paid'])->assertStatus(409);

        $this->assertSame(Order::CANCELED, $order->fresh()->status);
    }

    public function test_rota_antiga_fora_da_api_nao_existe_mais(): void
    {
        $this->post('/webhook/pedidos', ['id' => 1, 'status' => 'paid'])->assertNotFound();
    }
}
