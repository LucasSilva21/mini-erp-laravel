<?php

use App\Http\Controllers\OrderWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Webhook de status de pedidos: sem CSRF (é chamado por outro sistema), mas exige
// assinatura HMAC no cabeçalho X-Signature e tem limite de requisições.
Route::post('/webhook/pedidos', [OrderWebhookController::class, 'handle'])
    ->middleware(['webhook.signature', 'throttle:60,1'])
    ->name('webhook.orders');
