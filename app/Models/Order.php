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
    ];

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