<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderStatusService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderWebhookController extends Controller
{
    public function __construct(private readonly OrderStatusService $statuses)
    {
    }

    public function handle(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id' => ['required', 'integer', 'exists:orders,id'],
            'status' => ['required', 'string', Rule::in(OrderStatusService::acceptedStatuses())],
        ]);

        try {
            $order = $this->statuses->update(Order::findOrFail($data['id']), $data['status']);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return response()->json([
            'message' => $order->status === Order::CANCELED
                ? 'Pedido cancelado e estoque devolvido.'
                : 'Status atualizado com sucesso.',
            'status' => $order->status,
        ]);
    }
}
