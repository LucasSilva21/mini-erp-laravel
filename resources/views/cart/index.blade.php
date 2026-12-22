@extends('layouts.app')

@section('content')
    <h1>Carrinho</h1>

    @if($summary->isEmpty())
        <p class="text-muted">Seu carrinho está vazio.</p>
        <a href="{{ route('products.index') }}" class="btn btn-primary">Ver produtos</a>
    @else
        {{-- Cupom --}}
        @if($summary->coupon)
            <form action="{{ route('cart.coupon.remove') }}" method="POST" class="mb-4">
                @csrf
                <span class="me-2">Cupom <strong>{{ $summary->coupon->code }}</strong> aplicado.</span>
                <button class="btn btn-sm btn-outline-secondary">Remover cupom</button>
            </form>
        @else
            <form action="{{ route('cart.coupon.apply') }}" method="POST" class="mb-4">
                @csrf
                <label for="coupon_code">Cupom de Desconto</label>
                <div class="d-flex gap-2">
                    <input type="text" name="coupon_code" id="coupon_code" class="form-control" placeholder="Digite o cupom" required maxlength="50">
                    <button class="btn btn-success">Aplicar</button>
                </div>
            </form>
        @endif

        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Produto</th>
                    <th>Preço</th>
                    <th>Quantidade</th>
                    <th>Total</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($summary->lines as $line)
                    <tr>
                        <td>{{ $line->name() }}</td>
                        <td>{{ \App\Support\Money::brl($line->unitCents) }}</td>
                        <td>{{ $line->quantity }}</td>
                        <td>{{ \App\Support\Money::brl($line->totalCents()) }}</td>
                        <td>
                            <form action="{{ route('cart.remove', $line->key) }}" method="POST">
                                @csrf
                                <button class="btn btn-sm btn-danger">Remover</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <p><strong>Subtotal:</strong> {{ \App\Support\Money::brl($summary->subtotalCents) }}</p>
        <p><strong>Frete:</strong> {{ \App\Support\Money::brl($summary->shippingCents) }}</p>
        @if($summary->discountCents > 0)
            <p><strong>Desconto:</strong> - {{ \App\Support\Money::brl($summary->discountCents) }}</p>
        @endif
        <p><strong>Total:</strong> {{ \App\Support\Money::brl($summary->totalCents()) }}</p>

        <hr>

        <h4>Finalizar pedido</h4>
        <form action="{{ route('orders.store') }}" method="POST" class="mb-5">
            @csrf
            <div class="mb-3">
                <label for="email">E-mail para confirmação</label>
                <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" required>
            </div>
            <div class="mb-3">
                <label for="cep">CEP</label>
                <input type="text" name="cep" id="cep" class="form-control" maxlength="9" placeholder="00000-000" value="{{ old('cep') }}" required>
            </div>
            <div class="mb-3">
                <label for="rua">Rua</label>
                <input type="text" name="rua" id="rua" class="form-control" value="{{ old('rua') }}" required>
            </div>
            <div class="row">
                <div class="col-md-3 mb-3">
                    <label for="numero">Número</label>
                    <input type="text" name="numero" id="numero" class="form-control" maxlength="20" value="{{ old('numero') }}" required>
                </div>
                <div class="col-md-9 mb-3">
                    <label for="bairro">Bairro</label>
                    <input type="text" name="bairro" id="bairro" class="form-control" value="{{ old('bairro') }}" required>
                </div>
            </div>
            <div class="row">
                <div class="col-md-9 mb-3">
                    <label for="cidade">Cidade</label>
                    <input type="text" name="cidade" id="cidade" class="form-control" value="{{ old('cidade') }}" required>
                </div>
                <div class="col-md-3 mb-3">
                    <label for="uf">UF</label>
                    <input type="text" name="uf" id="uf" class="form-control" maxlength="2" value="{{ old('uf') }}" required>
                </div>
            </div>

            <button class="btn btn-primary">Finalizar Pedido</button>
        </form>

        <script>
            // Preenche o endereço pelo CEP (ViaCEP). Os campos continuam editáveis e
            // o servidor valida tudo novamente.
            document.getElementById('cep').addEventListener('blur', function () {
                const cep = this.value.replace(/\D/g, '');
                if (cep.length !== 8) return;

                fetch(`https://viacep.com.br/ws/${cep}/json/`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.erro) {
                            alert('CEP não encontrado!');
                            return;
                        }
                        document.getElementById('rua').value = data.logradouro;
                        document.getElementById('bairro').value = data.bairro;
                        document.getElementById('cidade').value = data.localidade;
                        document.getElementById('uf').value = data.uf;
                    })
                    .catch(() => alert('Erro ao consultar o CEP.'));
            });
        </script>
    @endif
@endsection
