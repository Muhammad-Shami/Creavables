<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductOrderRule extends Model
{
    protected $table = 'product_order_rules';

    protected $primaryKey = 'rule_id';

    public $timestamps = false;

    protected $fillable = [
        'category_id',
        'minimum_quantity'
    ];

    public function category()
    {
        return $this->belongsTo(
            Category::class,
            'category_id',
            'category_id'
        );
    }
}
