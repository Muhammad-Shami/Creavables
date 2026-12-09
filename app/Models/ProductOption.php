<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductOption extends Model
{
    protected $table = 'product_options';

    protected $primaryKey = 'option_id';

    public $timestamps = false;

    protected $fillable = [
        'product_id',
        'option_name',
        'price',
        'is_available'
    ];

    public function product()
    {
        return $this->belongsTo(
            Product::class,
            'product_id',
            'product_id'
        );
    }
}