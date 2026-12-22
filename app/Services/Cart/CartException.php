<?php

namespace App\Services\Cart;

use RuntimeException;

/** Erro de regra de negócio do carrinho; a mensagem é segura para exibir ao usuário. */
class CartException extends RuntimeException
{
}
