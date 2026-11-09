<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class OrderDetail extends Model {
    protected $table='Order Details'; protected $primaryKey='detail_id'; public $timestamps=false;
    protected $fillable=['order_id','product_id','quantity','unit_price','subtotal'];
}