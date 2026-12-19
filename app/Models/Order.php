<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $table = 'orders';
    protected $primaryKey = 'order_id';
    public $timestamps = false;

    // All statuses the admin can choose, in the order they normally happen.
    public const STATUSES = ['Pending', 'Confirmed', 'Baking', 'Decorating', 'Out for Delivery', 'Delivered', 'Cancelled'];

    // Share of a custom cake's price that must be paid online before the order can be confirmed.
    public const ADVANCE_PERCENT = 30;

    // Steps shown on the customer tracking timeline.
    public const TRACKING_STEPS = ['Pending', 'Confirmed', 'Baking', 'Decorating', 'Out for Delivery', 'Delivered'];

    protected $fillable = [
        'user_id',
        'customer_name',
        'phone',
        'address',
        'city',
        'instructions',
        'total',
        'payment_method',
        'status',
        'order_date',
        'whatsapp_opt_in',
        'email',
        'payment_status',
        'advance_amount',
        'advance_paid_at',
        'balance_amount',
        'balance_paid_at',
    ];

    public static function advanceFor(float $customCakeTotal): float
    {
        return round($customCakeTotal * self::ADVANCE_PERCENT / 100, 2);
    }

    // Advance state for an order row (Eloquent model or query builder row).
    public static function advanceStatus(object $order): ?string
    {
        if (($order->advance_amount ?? null) === null) {
            return null;
        }
        if (!empty($order->advance_paid_at)) {
            return 'Paid';
        }

        return in_array($order->status ?? null, ['Cancelled'], true) || ($order->payment_status ?? null) === 'Failed'
            ? 'Failed'
            : 'Awaiting Payment';
    }

    public static function balanceDue(object $order): float
    {
        if (($order->advance_amount ?? null) === null || !empty($order->balance_paid_at)) {
            return 0.0;
        }

        return max(0, (float) ($order->balance_amount ?? ((float) $order->total - (float) $order->advance_amount)));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(OrderDetail::class, 'order_id', 'order_id');
    }

    public function statusUpdates(): HasMany
    {
        return $this->hasMany(OrderStatusUpdate::class, 'order_id', 'order_id');
    }
}