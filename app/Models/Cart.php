<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Cart extends Model {
    protected $table='Cart'; protected $primaryKey='cart_id'; public $timestamps=false;
    protected $fillable=['user_id','product_id','quantity'];
}