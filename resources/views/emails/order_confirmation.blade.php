<h1>Pedido #{{ $order->id }} confirmado</h1>
<p>Obrigado pelo seu pedido!</p>

<table cellpadding="6" cellspacing="0" border="1">
    <tr><th align="left">Item</th><th>Qtd</th><th align="right">Total</th></tr>
    @foreach($order->items as $item)
        <tr>
            <td>{{ $item->name }}</td>
            <td align="center">{{ $item->quantity }}</td>
            <td align="right">{{ \App\Support\Money::brl(\App\Support\Money::toCents($item->unit_price) * $item->quantity) }}</td>
        </tr>
    @endforeach
</table>

<p>
    Subtotal: {{ \App\Support\Money::brl(\App\Support\Money::toCents($order->subtotal)) }}<br>
    Frete: {{ \App\Support\Money::brl(\App\Support\Money::toCents($order->freight)) }}<br>
    @if($order->discount > 0)
        Desconto: - {{ \App\Support\Money::brl(\App\Support\Money::toCents($order->discount)) }}<br>
    @endif
    <strong>Total: {{ \App\Support\Money::brl(\App\Support\Money::toCents($order->total)) }}</strong>
</p>

<p>
    <strong>Endereço de entrega:</strong>
    {{ $order->address['rua'] }}, {{ $order->address['numero'] }} - {{ $order->address['bairro'] }},
    {{ $order->address['cidade'] }}/{{ $order->address['uf'] }} - CEP {{ $order->address['cep'] }}
</p>
