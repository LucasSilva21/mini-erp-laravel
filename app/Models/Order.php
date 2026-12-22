<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    public const PENDING = 'pending';

    public const PAID = 'paid';

    public const SHIPPED = 'shipped';

    public const DELIVERED = 'delivered';

    public const CANCELED = 'canceled';

    public const STATUSES = [self::PENDING, self::PAID, self::SHIPPED, self::DELIVERED, self::CANCELED];

    protected $fillable = [
        'subtotal',
        'freight',
        'discount',
        'total',
        'status',
        'address',
        'customer_email',
        'coupon_id',
    ];

    protected $casts = [
        'address' => 'array',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }
}
