<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'discount', 'min_value', 'expires_at'];

    protected $casts = [
        'expires_at' => 'date',
    ];

    public static function normalizeCode(string $code): string
    {
        return strtoupper(trim($code));
    }

    public function setCodeAttribute(string $value): void
    {
        $this->attributes['code'] = self::normalizeCode($value);
    }

    /** Válido durante todo o dia de `expires_at` (antes expirava à meia-noite do próprio dia). */
    public function isValid(): bool
    {
        return $this->expires_at !== null && ! $this->expires_at->copy()->endOfDay()->isPast();
    }

    public function minValueCents(): int
    {
        return Money::toCents($this->min_value);
    }

    /** O desconto nunca passa do subtotal (o total não fica negativo). */
    public function discountCentsFor(int $subtotalCents): int
    {
        return min(Money::toCents($this->discount), max($subtotalCents, 0));
    }
}
