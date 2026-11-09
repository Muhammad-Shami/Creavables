<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Order extends Model {
    protected $table='Orders'; protected $primaryKey='order_id'; public $timestamps=false;
    protected $fillable=['user_id','customer_name','phone','address','city','instructions','total','payment_method','status','order_date'];
}