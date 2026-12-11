<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderStatusUpdate extends Model
{
    protected $table = 'order_status_updates';
    protected $primaryKey = 'update_id';
    const UPDATED_AT = null;

    protected $fillable = ['order_id', 'status'];

    // Saves one line of the order's tracking history.
    public static function record(int $orderId, string $status): void
    {
        self::create(['order_id' => $orderId, 'status' => $status]);
    }
}
