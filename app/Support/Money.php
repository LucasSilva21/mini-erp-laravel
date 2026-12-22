<?php

namespace App\Support;

/**
 * Valores monetários trafegam como inteiros em centavos dentro da aplicação
 * (evita erros de ponto flutuante) e só viram texto na borda.
 */
final class Money
{
    public static function toCents(string|int|float|null $value): int
    {
        return (int) round(((float) ($value ?? 0)) * 100);
    }

    /** Ex.: 12345 => "123.45" (formato aceito pelas colunas decimal). */
    public static function toDecimal(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    /** Ex.: 12345 => "R$ 123,45". */
    public static function brl(int $cents): string
    {
        return 'R$ '.number_format($cents / 100, 2, ',', '.');
    }
}
