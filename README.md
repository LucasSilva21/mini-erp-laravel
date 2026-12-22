# Mini ERP (Laravel)

Mini ERP em **Laravel 10** para controle de **produtos com variações e estoque**, **carrinho**, **cupons de desconto**, **cálculo de frete**, **checkout com consulta de CEP (ViaCEP)** e **webhook** de atualização de pedidos.

![Testes](https://github.com/LucasSilva21/mini-erp-laravel/actions/workflows/tests.yml/badge.svg)

## Funcionalidades

- **Produtos e variações** (nome, preço, estoque e preço próprio por variação) — área administrativa com login.
- **Carrinho** na sessão: escolha de variação, controle de estoque, preço sempre lido do banco.
- **Frete** calculado no servidor:

  | Subtotal | Frete |
  |---|---|
  | R$ 52,00 a R$ 166,59 | R$ 15,00 |
  | acima de R$ 200,00 | grátis |
  | demais valores | R$ 20,00 |

- **Cupons** (código, desconto fixo, valor mínimo, validade). O cupom aplicado fica na sessão, é revalidado no checkout e gravado no pedido. O desconto nunca deixa o total negativo e o cupom vale durante todo o último dia.
- **Checkout**: e-mail e endereço validados no servidor (CEP preenchido via ViaCEP), pedido e itens gravados **em transação**, estoque baixado com lock, e-mail de confirmação para o cliente.
- **Webhook** `POST /api/webhook/pedidos` com **assinatura HMAC-SHA256**: atualiza o status; cancelar mantém o pedido e **devolve o estoque**.

## Como rodar

Requisitos: PHP 8.1+ (com `pdo_mysql`), Composer e MySQL.

```bash
git clone https://github.com/LucasSilva21/mini-erp-laravel.git
cd mini-erp-laravel
composer install
cp .env.example .env
php artisan key:generate
```

Configure no `.env` o banco (`DB_*`), o administrador (`ADMIN_EMAIL`, `ADMIN_PASSWORD`) e o segredo do webhook (`WEBHOOK_SECRET`). Depois:

```bash
php artisan migrate --seed     # cria as tabelas e o usuário administrador
php artisan serve              # http://localhost:8000
```

> Alternativa às migrations: importar `database/estrutura.sql` no MySQL.

- Vitrine, carrinho e checkout são públicos.
- Produtos (cadastro/edição) e cupons ficam atrás do login em `/login`.

## Webhook de pedidos

`POST /api/webhook/pedidos` — corpo JSON com `id` (pedido) e `status`: `pending`, `paid`, `shipped`, `delivered` ou `canceled` (`cancelado` também é aceito).

O cabeçalho `X-Signature` deve conter o HMAC-SHA256 (hex) do **corpo bruto** usando `WEBHOOK_SECRET`:

```bash
BODY='{"id":1,"status":"paid"}'
SIG=$(printf '%s' "$BODY" | openssl dgst -sha256 -hmac "$WEBHOOK_SECRET" | awk '{print $NF}')

curl -X POST http://localhost:8000/api/webhook/pedidos \
     -H "Content-Type: application/json" -H "X-Signature: $SIG" -d "$BODY"
```

| Resposta | Quando |
|---|---|
| 200 | status atualizado (cancelar é idempotente) |
| 401 | assinatura ausente ou inválida |
| 409 | pedido já cancelado não pode mudar de status |
| 422 | `id` inexistente ou `status` fora da lista |
| 503 | `WEBHOOK_SECRET` não configurado (a rota fica fechada) |

## Testes e qualidade

```bash
vendor/bin/phpunit        # 85 testes (SQLite em memória, não precisa de MySQL)
vendor/bin/pint --test    # estilo (PSR-12)
```

Os testes cobrem frete por faixa, cupom (último dia, mínimo, teto), carrinho e estoque, checkout (transação, rollback, e-mail), webhook (assinatura, cancelamento), autenticação e CRUD. A pipeline do GitHub Actions roda Pint e PHPUnit a cada push.

## Estrutura

```
app/
├── Http/Controllers/      # finos: validam (FormRequest), chamam um serviço e respondem
├── Http/Requests/         # AddToCartRequest, StoreOrderRequest, ProductRequest, CouponRequest
├── Http/Middleware/       # VerifyWebhookSignature
├── Services/
│   ├── Cart/              # CartService (sessão), CartSummary, CartLine
│   ├── ShippingCalculator # regra de frete
│   ├── CheckoutService    # pedido + estoque em transação
│   └── OrderStatusService # status/cancelamento
├── Models/                # Product, ProductVariation, Coupon, Order, OrderItem
└── Support/Money          # centavos <-> decimal/"R$ 1,00"
```

## Decisões

- **Dinheiro em centavos (inteiros)** dentro da aplicação, sem `float` nos cálculos.
- **O servidor decide os valores**: preço, frete, desconto e total são recalculados do banco no checkout; nada vem do formulário.
- **Pedido guarda um retrato da compra** (`order_items` com nome e preço da época).
- **Webhook fail-closed**: sem segredo configurado, ninguém consegue chamar.

## Próximos passos

Atualizar para uma versão atual do Laravel/PHP (Laravel 10 e PHP 8.1 já saíram de suporte), cupom percentual, remoção de variações na edição, painel de pedidos e Docker/Sail.
