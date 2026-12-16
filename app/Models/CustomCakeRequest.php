<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomCakeRequest extends Model
{
    protected $table = 'custom_cake_requests';
    protected $primaryKey = 'request_id';

    // Share of the final price the customer must pay before a custom order is confirmed.
    public const ADVANCE_PERCENT = 40;

    protected $fillable = [
        'token', 'user_id', 'customer_name', 'phone', 'email',
        'delivery_address', 'city', 'flavour', 'size', 'design_description',
        'cake_message', 'reference_image', 'special_instructions',
        'preferred_date', 'status', 'final_price', 'advance_amount',
        'advance_received', 'admin_notes', 'order_id',
    ];

    protected $casts = [
        'preferred_date' => 'date',
        'final_price' => 'decimal:2',
        'advance_amount' => 'decimal:2',
        'advance_received' => 'boolean',
    ];
}
