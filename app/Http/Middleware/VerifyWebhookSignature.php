<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Valida o cabeçalho `X-Signature`: HMAC-SHA256 (hex) do corpo bruto da requisição,
 * usando WEBHOOK_SECRET. Sem segredo configurado a rota fica fechada (fail closed).
 */
class VerifyWebhookSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('services.orders_webhook.secret');

        if ($secret === '') {
            Log::warning('Webhook de pedidos chamado, mas WEBHOOK_SECRET não está configurado.');

            return response()->json(['message' => 'Webhook não configurado.'], 503);
        }

        $received = preg_replace('/^sha256=/i', '', (string) $request->header('X-Signature'));
        $expected = hash_hmac('sha256', $request->getContent(), $secret);

        if ($received === '' || ! hash_equals($expected, $received)) {
            return response()->json(['message' => 'Assinatura inválida.'], 401);
        }

        // Cliente de webhook não manda Accept: queremos erros de validação em JSON (422), não redirect.
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
