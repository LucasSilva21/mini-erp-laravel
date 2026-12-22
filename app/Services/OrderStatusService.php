<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;

class OrderStatusService
{
    /** Sinônimo aceito por compatibilidade com o webhook original. */
    private const ALIASES = ['cancelado' => Order::CANCELED];

    /** @return list<string> */
    public static function acceptedStatuses(): array
    {
        return [...Order::STATUSES, ...array_keys(self::ALIASES)];
    }

    /**
     * Atualiza o status. Cancelar mantém o pedido (histórico) e devolve o estoque, uma única vez.
     * Pedido cancelado é definitivo.
     *
     * @throws \DomainException quando o pedido já está cancelado e outro status é pedido
     */
    public function update(Order $order, string $status): Order
    {
        $status = self::ALIASES[$status] ?? $status;

        return DB::transaction(function () use ($order, $status) {
            $order = Order::with('items.variation')->lockForUpdate()->findOrFail($order->id);

            if ($order->status === Order::CANCELED) {
                if ($status === Order::CANCELED) {
                    return $order; // idempotente: webhook repetido não devolve estoque duas vezes
                }
                throw new \DomainException('Pedido cancelado não pode mudar de status.');
            }

            if ($status === Order::CANCELED) {
                foreach ($order->items as $item) {
                    $item->variation?->increment('stock', $item->quantity);
                }
            }

            $order->update(['status' => $status]);

            return $order;
        });
    }
}
