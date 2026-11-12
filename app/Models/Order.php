<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model {
    protected $table = 'Orders';
    protected $primaryKey = 'order_id';
    public $timestamps = false;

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
        'order_date'
    ];

    protected $casts = [
        'total' => 'decimal:2',
        'order_date' => 'datetime'
    ];

    public function details() {
        return $this->hasMany(OrderDetail::class, 'order_id', 'order_id');
    }

    public function items() {
        return $this->hasMany(OrderDetail::class, 'order_id', 'order_id');
    }

    public function user() {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}
